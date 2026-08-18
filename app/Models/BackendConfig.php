<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\S3Config;

class BackendConfig extends Model
{
    protected $fillable = [
        'name',
        'region',
        'api_url',
        'api_key',
        'is_active',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::saved(function ($model) {
            Cache::forget('active_backend_nodes_v2');
            Cache::forget('swagger_data_merged_' . $model->id);
            Cache::forget('swagger_tags_merged_' . $model->id);
        });

        static::deleted(function ($model) {
            Cache::forget('active_backend_nodes_v2');
            Cache::forget('swagger_data_merged_' . $model->id);
            Cache::forget('swagger_tags_merged_' . $model->id);
        });
    }

    /**
     * Clear merged swagger cache for a specific node or all active nodes.
     *
     * @param int|string|null $nodeId
     * @return void
     */
    public static function clearSwaggerCache($nodeId = null): void
    {
        if ($nodeId) {
            Cache::forget('swagger_data_merged_' . $nodeId);
            Cache::forget('swagger_tags_merged_' . $nodeId);
        } else {
            try {
                $nodes = self::all();
                foreach ($nodes as $node) {
                    Cache::forget('swagger_data_merged_' . $node->id);
                    Cache::forget('swagger_tags_merged_' . $node->id);
                }
            } catch (\Exception $e) {
                // Ignore if DB not ready
            }
        }
    }

    /**
     * Pre-warm and refresh Swagger schema caches across all active backend nodes concurrently.
     */
    public static function warmAllNodesCache(): array
    {
        $nodes = self::where('is_active', true)->get();
        if ($nodes->isEmpty()) {
            return [];
        }

        return \App\Services\ConcurrencyService::map($nodes, function ($node) {
            return [
                'node_id' => $node->id,
                'name' => $node->name,
                'data' => self::getSwaggerData($node),
            ];
        });
    }

    /**
     * Get swagger OpenAPI documentation data dynamically from backend node and inject local uploaders.
     *
     * @param BackendConfig|null $node
     * @return array
     */
    public static function getSwaggerData($node = null)
    {
        if (!$node) {
            $node = self::where('is_active', true)->first();
        }
        if (!$node) {
            return [];
        }

        $cacheKey = 'swagger_data_merged_' . $node->id;
        
        // If valid cached data exists, return it immediately
        $cached = Cache::get($cacheKey);
        if (!empty($cached) && is_array($cached) && !empty($cached['paths'])) {
            return $cached;
        }

        // Fetch fresh data from backend node
        try {
            $response = Http::timeout(10)
                ->withoutVerifying()
                ->withHeaders(['x-api-key' => $node->api_key])
                ->get($node->api_url . '/api/misc/api-route-list');
            
            if ($response->successful()) {
                $swagger = $response->json();
            } else {
                $swagger = [];
            }
        } catch (\Exception $e) {
            Log::error('Swagger fetch error: ' . $e->getMessage());
            $swagger = [];
        }

        // Ensure paths key exists
        if (!isset($swagger['paths']) || !is_array($swagger['paths'])) {
            $swagger['paths'] = [];
        }

        // Clean internal system routes
        foreach ($swagger['paths'] as $routePath => $methods) {
            if (str_contains($routePath, 'api-route-list') || str_contains($routePath, 'stats')) {
                unset($swagger['paths'][$routePath]);
            }
        }

        // Inject Uploader routes from active S3 configurations dynamically
        try {
            $s3Configs = S3Config::where('is_active', true)->get();
            $uploaderPaths = [];
            
            // Define the template once since the upload payload schema is identical
            $uploaderTemplate = [
                'post' => [
                    'tags' => ['Uploader'],
                    'summary' => 'Upload file to S3',
                    'description' => 'Upload a file directly to the S3 Compatible bucket using the configured storage connector.',
                    'parameters' => [],
                    'requestBody' => [
                        'required' => true,
                        'content' => [
                            'multipart/form-data' => [
                                'schema' => [
                                    'type' => 'object',
                                    'properties' => [
                                        'file' => [
                                            'type' => 'string',
                                            'format' => 'binary',
                                            'description' => 'The file to upload'
                                        ]
                                    ],
                                    'required' => ['file']
                                ]
                            ]
                        ],
                        'responses' => [
                            '200' => [
                                'description' => 'File uploaded successfully',
                                'content' => [
                                    'application/json' => [
                                        'schema' => [
                                            'type' => 'object',
                                            'properties' => [
                                                'success' => [
                                                    'type' => 'boolean'
                                                ],
                                                'url' => [
                                                    'type' => 'string'
                                                ],
                                                'fileName' => [
                                                    'type' => 'string'
                                                ],
                                                'size' => [
                                                    'type' => 'integer'
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ];

            foreach ($s3Configs as $s3) {
                $routePath = '/api/uploader/' . $s3->name;
                
                // Clone template and customize dynamically
                $spec = $uploaderTemplate;
                $spec['post']['summary'] = ucfirst($s3->name);
                $spec['post']['description'] = 'Upload file to S3 Compatible storage.';
                
                $uploaderPaths[$routePath] = $spec;
            }

            // Place uploader routes at the very beginning of the paths array
            $swagger['paths'] = array_merge($uploaderPaths, $swagger['paths']);
        } catch (\Exception $ex) {
            Log::error('Uploader routes injection failed: ' . $ex->getMessage());
        }

        // Only store in cache if we successfully retrieved paths (never cache empty failed responses)
        if (!empty($swagger['paths'])) {
            Cache::put($cacheKey, $swagger, 300); // 5-minute TTL
        }

        return $swagger;
    }

    /**
     * Get all unique tags (categories) from the merged swagger data.
     *
     * @param BackendConfig|null $node
     * @return array
     */
    public static function getSwaggerTags($node = null)
    {
        if (!$node) {
            $node = self::where('is_active', true)->first();
        }
        if (!$node) {
            return [];
        }

        $cacheKey = 'swagger_tags_merged_' . $node->id;
        $cached = Cache::get($cacheKey);
        if (!empty($cached) && is_array($cached)) {
            return $cached;
        }

        $swagger = self::getSwaggerData($node);
        $tags = [];
        if (isset($swagger['paths'])) {
            foreach ($swagger['paths'] as $path => $methods) {
                foreach ($methods as $method => $details) {
                    if (isset($details['tags']) && is_array($details['tags'])) {
                        foreach ($details['tags'] as $tg) {
                            $tags[$tg] = true;
                        }
                    }
                }
            }
        }
        $tagsList = array_keys($tags);

        // Prioritize 'Uploader' tag by putting it at the very top of the list
        if (($key = array_search('Uploader', $tagsList)) !== false) {
            unset($tagsList[$key]);
            array_unshift($tagsList, 'Uploader');
        }

        if (!empty($tagsList)) {
            Cache::put($cacheKey, $tagsList, 300); // 5-minute TTL
        }

        return $tagsList;
    }
}

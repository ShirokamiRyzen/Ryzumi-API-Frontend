<?php

use Livewire\Component;
use App\Models\BackendConfig;

new class extends Component
{
    public $tag;
    public $endpoints = [];
    public $api_url = '';
    public $api_key = '';
    public $node_name = '';

    public function mount($tag)
    {
        $this->tag = urldecode($tag);
        $node = BackendConfig::where('is_active', true)->first();
        if ($node) {
            $this->api_url = $node->api_url;
            $this->api_key = $node->api_key;
            $this->node_name = $node->name;

            // Fetch live swagger documentation
            $swagger = \Illuminate\Support\Facades\Cache::remember('swagger_data_' . $node->id, 60, function () use ($node) {
                try {
                    $response = \Illuminate\Support\Facades\Http::timeout(5)
                        ->withToken($node->api_key)
                        ->get($node->api_url . '/api/misc/api-route-list');
                    if ($response->successful()) {
                        return $response->json();
                    }
                } catch (\Exception $e) {
                    // Unreachable or offline
                }
                return [];
            });

            if (isset($swagger['paths'])) {
                $filtered = [];
                foreach ($swagger['paths'] as $path => $methods) {
                    foreach ($methods as $method => $details) {
                        if (isset($details['tags']) && is_array($details['tags'])) {
                            if (in_array($this->tag, $details['tags'])) {
                                $filtered[] = [
                                    'path' => $path,
                                    'method' => strtoupper($method),
                                    'summary' => $details['summary'] ?? 'No summary',
                                    'description' => $details['description'] ?? 'No description',
                                    'parameters' => $details['parameters'] ?? [],
                                    'requestBody' => $details['requestBody'] ?? null,
                                ];
                            }
                        }
                    }
                }
                $this->endpoints = $filtered;
            }
        }
    }
};
?>

<div class="space-y-6 max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-slate-800 dark:text-white font-cute">{{ $tag }} Services</h2>
            <p class="text-xs text-slate-400 mt-1">
                Running Node: <strong class="text-pink-500">{{ $node_name ?: 'None' }}</strong> ({{ $api_url ?: 'Unreachable' }})
            </p>
        </div>
        <div class="px-4 py-2 rounded-xl bg-pink-500/10 border border-pink-500/20 text-pink-600 dark:text-pink-400 text-xs font-bold font-mono">
            Authorization: Bearer <span class="text-violet-500">{{ $api_key ? substr($api_key, 0, 6) . '***' . substr($api_key, -4) : 'Not Set' }}</span>
        </div>
    </div>

    <!-- Endpoint Loop -->
    <div class="space-y-6">
        @forelse ($endpoints as $index => $ep)
            @php
                $methodColor = [
                    'GET' => 'bg-emerald-100 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-200 dark:border-emerald-500/30',
                    'POST' => 'bg-blue-100 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 border-blue-200 dark:border-blue-500/30',
                    'DELETE' => 'bg-rose-100 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-200 dark:border-rose-500/30'
                ][$ep['method']] ?? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-700';
                
                $idSafe = 'ep_' . $index;
            @endphp

            <div class="glass-card-static p-6 rounded-[2rem] shadow-sm space-y-4" id="card_{{ $idSafe }}">
                <!-- Method & Path Bar -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b border-slate-100 dark:border-[#202230] pb-4">
                    <div class="flex items-center gap-3">
                        <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold border {{ $methodColor }}">
                            {{ $ep['method'] }}
                        </span>
                        <code class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-white font-mono select-all">{{ $ep['path'] }}</code>
                    </div>
                    <span class="text-xs font-bold text-slate-400 dark:text-slate-500">{{ $ep['summary'] }}</span>
                </div>

                <!-- Description -->
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $ep['description'] }}</p>

                <!-- Try it Out section -->
                <div class="bg-slate-50/50 dark:bg-[#11131e]/50 border border-slate-200 dark:border-[#202230] rounded-2xl p-4 md:p-6 space-y-4">
                    <h4 class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest flex items-center gap-2">
                        <i class="fas fa-flask"></i> Interactive Sandbox (Test Endpoint)
                    </h4>

                    <!-- Inputs Dynamic Generation -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4" id="inputs_{{ $idSafe }}">
                        @foreach ($ep['parameters'] as $param)
                            @if (isset($param['in']) && $param['in'] === 'query')
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold text-slate-500 dark:text-slate-400 block font-mono">
                                        {{ $param['name'] }} @if($param['required'] ?? false) <span class="text-rose-500">*</span> @endif
                                    </label>
                                    <input type="text" data-param-name="{{ $param['name'] }}" data-param-in="query"
                                        class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] text-slate-700 dark:text-slate-200 text-xs outline-none focus:border-pink-500 transition-all font-semibold"
                                        placeholder="{{ $param['description'] ?? 'Value' }}">
                                </div>
                            @endif
                        @endforeach

                        <!-- Request body content (e.g. multipart file upload) -->
                        @if ($ep['requestBody'])
                            @php
                                $props = $ep['requestBody']['content']['multipart/form-data']['schema']['properties'] ?? [];
                            @endphp
                            @foreach ($props as $propName => $propDetails)
                                <div class="space-y-1">
                                    <label class="text-[10px] font-bold text-slate-500 dark:text-slate-400 block font-mono">
                                        {{ $propName }} (File Upload)
                                    </label>
                                    <input type="file" data-param-name="{{ $propName }}" data-param-in="body-file"
                                        class="w-full px-3 py-1.5 rounded-xl bg-white dark:bg-[#181a24] border border-slate-200 dark:border-[#202230] text-slate-500 text-xs file:mr-4 file:py-1 file:px-3 file:rounded-lg file:border-0 file:text-[10px] file:font-bold file:bg-pink-50 file:text-pink-600 hover:file:bg-pink-100 transition-all outline-none font-semibold">
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center gap-4">
                        <button onclick="executeSandbox('{{ $idSafe }}', '{{ $ep['method'] }}', '{{ $ep['path'] }}')"
                            class="px-4 py-2 rounded-xl bg-pink-500 hover:bg-pink-600 text-white font-bold text-xs shadow-md shadow-pink-500/10 hover:shadow-pink-500/20 transition-all flex items-center gap-2 cursor-pointer">
                            <i class="fas fa-play text-[10px]"></i> Execute Request
                        </button>
                    </div>

                    <!-- Sandbox Result display -->
                    <div class="hidden space-y-2 mt-4" id="result_wrapper_{{ $idSafe }}">
                        <div class="flex justify-between items-center text-[10px] text-slate-400">
                            <span>RESPONSE STATUS: <strong class="text-pink-500" id="status_{{ $idSafe }}">200 OK</strong></span>
                            <span id="time_{{ $idSafe }}">-- ms</span>
                        </div>
                        <div class="relative">
                            <pre class="bg-[#11131e] text-emerald-400 font-mono text-[10px] p-4 rounded-xl overflow-x-auto max-h-72 select-all" id="response_{{ $idSafe }}">Loading...</pre>
                        </div>
                    </div>
                </div>
            </div>
        @forelse
            <div class="glass-card-static p-8 rounded-[2rem] text-center italic text-slate-400 dark:text-slate-600 select-none">
                No endpoints registered under this tag.
            </div>
        @endforelse
    </div>

    <!-- Script to execute the request on client side directly to bypass proxy load -->
    <script data-navigate-once>
        window.executeSandbox = function(idSafe, method, path) {
            const cardEl = document.getElementById('card_' + idSafe);
            const wrapperEl = document.getElementById('result_wrapper_' + idSafe);
            const statusEl = document.getElementById('status_' + idSafe);
            const timeEl = document.getElementById('time_' + idSafe);
            const responseEl = document.getElementById('response_' + idSafe);

            if (!wrapperEl || !statusEl || !timeEl || !responseEl) return;

            wrapperEl.classList.remove('hidden');
            responseEl.innerText = 'Sending request...';
            responseEl.className = 'bg-[#11131e] text-yellow-400 font-mono text-[10px] p-4 rounded-xl overflow-x-auto max-h-72 select-all';

            // Use node's API key from backend config
            const devToken = @js($api_key ?? '');

            // Gather parameters
            const container = document.getElementById('inputs_' + idSafe);
            const queryParams = new URLSearchParams();
            const formData = new FormData();
            let hasFiles = false;

            if (container) {
                const inputs = container.querySelectorAll('input');
                inputs.forEach(input => {
                    const name = input.getAttribute('data-param-name');
                    const type = input.getAttribute('data-param-in');
                    if (type === 'query' && input.value.trim() !== '') {
                        queryParams.append(name, input.value.trim());
                    } else if (type === 'body-file' && input.files[0]) {
                        formData.append(name, input.files[0]);
                        hasFiles = true;
                    }
                });
            }

            const startTime = performance.now();
            const nodeUrl = "{{ $api_url }}";
            let fetchUrl = nodeUrl + path;

            if (queryParams.toString()) {
                fetchUrl += '?' + queryParams.toString();
            }

            const headers = {
                'Authorization': 'Bearer ' + devToken
            };

            const options = {
                method: method,
                headers: headers
            };

            if (method === 'POST') {
                if (hasFiles) {
                    options.body = formData;
                    // Note: do not set Content-Type header manually when sending FormData,
                    // browser does it automatically with correct boundary limits!
                }
            }

            fetch(fetchUrl, options)
                .then(async (res) => {
                    const endTime = performance.now();
                    const duration = Math.round(endTime - startTime);
                    timeEl.innerText = duration + ' ms';
                    statusEl.innerText = res.status + ' ' + res.statusText;

                    if (res.status >= 200 && res.status < 300) {
                        statusEl.className = 'text-emerald-500 font-bold';
                        responseEl.className = 'bg-[#11131e] text-emerald-400 font-mono text-[10px] p-4 rounded-xl overflow-x-auto max-h-72 select-all';
                    } else {
                        statusEl.className = 'text-rose-500 font-bold';
                        responseEl.className = 'bg-[#11131e] text-rose-400 font-mono text-[10px] p-4 rounded-xl overflow-x-auto max-h-72 select-all';
                    }

                    const isJson = res.headers.get('content-type')?.includes('application/json');
                    if (isJson) {
                        const json = await res.json();
                        responseEl.innerText = JSON.stringify(json, null, 2);
                    } else {
                        const text = await res.text();
                        responseEl.innerText = text || '(empty response body)';
                    }
                })
                .catch(err => {
                    const endTime = performance.now();
                    const duration = Math.round(endTime - startTime);
                    timeEl.innerText = duration + ' ms';
                    statusEl.innerText = 'Connection Failed';
                    statusEl.className = 'text-rose-500 font-bold';
                    responseEl.className = 'bg-[#11131e] text-rose-400 font-mono text-[10px] p-4 rounded-xl overflow-x-auto max-h-72 select-all';
                    responseEl.innerText = 'Error connecting to backend API Node. Make sure the Node server is running and CORS is enabled.\n\nDetails: ' + err.toString();
                });
        };
    </script>
</div>

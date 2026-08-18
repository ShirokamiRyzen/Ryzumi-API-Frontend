<?php

namespace App\Console\Commands;

use App\Models\BackendConfig;
use App\Services\ConcurrencyService;
use Illuminate\Console\Command;

class WarmApiCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:warm-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pre-warm and refresh API Swagger schemas and route caches concurrently using spatie/fork';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting concurrent API cache warming...');
        $startTime = microtime(true);

        $results = BackendConfig::warmAllNodesCache();

        $count = count($results);
        $duration = round((microtime(true) - $startTime) * 1000, 2);

        $isFork = ConcurrencyService::isForkSupported();
        $engine = $isFork ? 'spatie/fork (Parallel PCNTL Processes)' : 'Sequential Fallback';

        $this->info("Successfully pre-warmed {$count} backend node(s) in {$duration}ms using [{$engine}].");

        return self::SUCCESS;
    }
}

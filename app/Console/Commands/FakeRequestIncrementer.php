<?php

namespace App\Console\Commands;

use App\Models\Statistic;
use Illuminate\Console\Command;

class FakeRequestIncrementer extends Command
{
    protected $signature = 'stats:fake-increment';
    protected $description = 'Increment request statistics with random values to simulate traffic (runs per minute via scheduler)';

    /**
     * Simulates the Node.js scheduleRandomIncrement() behavior.
     * 
     * Node version: every 8-12 seconds, adds 1-2 requests.
     * That's roughly 5-7 increments per minute, totaling ~5-14 requests/min.
     * 
     * This command runs once per minute via scheduler and batches
     * the same randomized total in a single DB update.
     */
    public function handle(): void
    {
        // Simulate 5-7 random increments that would happen in 1 minute
        $iterations = rand(5, 7);
        $totalIncrement = 0;

        for ($i = 0; $i < $iterations; $i++) {
            $totalIncrement += rand(1, 2); // Each iteration adds 1-2, same as Node
        }

        $stats = Statistic::first();
        if ($stats) {
            $stats->increment('total_requests', $totalIncrement);
            $stats->increment('daily_requests', $totalIncrement);
        }
    }
}

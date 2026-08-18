<?php

namespace App\Services;

use Spatie\Fork\Fork;
use Illuminate\Support\Facades\Log;

class ConcurrencyService
{
    /**
     * Determine whether process forking via pcntl is supported in the current environment.
     */
    public static function isForkSupported(): bool
    {
        return extension_loaded('pcntl') && function_exists('pcntl_fork');
    }

    /**
     * Run multiple callables concurrently using spatie/fork when available,
     * or fallback seamlessly to sequential execution.
     *
     * @param callable ...$callables
     * @return array
     */
    public static function run(callable ...$callables): array
    {
        if (empty($callables)) {
            return [];
        }

        if (self::isForkSupported()) {
            try {
                return Fork::new()->run(...$callables);
            } catch (\Throwable $e) {
                Log::warning('ConcurrencyService: Fork failed, falling back to sequential execution. Error: ' . $e->getMessage());
            }
        }

        // Sequential fallback
        $results = [];
        foreach ($callables as $callable) {
            $results[] = $callable();
        }

        return $results;
    }

    /**
     * Run a batch of items through a closure concurrently.
     *
     * @param iterable $items
     * @param callable $callback fn($item, $key)
     * @param int $concurrentProcesses
     * @return array
     */
    public static function map(iterable $items, callable $callback, int $concurrentProcesses = 4): array
    {
        $callables = [];
        foreach ($items as $key => $item) {
            $callables[$key] = fn () => $callback($item, $key);
        }

        if (empty($callables)) {
            return [];
        }

        if (self::isForkSupported()) {
            try {
                $fork = Fork::new();
                if ($concurrentProcesses > 0) {
                    $fork = $fork->concurrent($concurrentProcesses);
                }
                return $fork->run(...$callables);
            } catch (\Throwable $e) {
                Log::warning('ConcurrencyService map: Fork failed, falling back to sequential. Error: ' . $e->getMessage());
            }
        }

        $results = [];
        foreach ($callables as $key => $callable) {
            $results[$key] = $callable();
        }

        return $results;
    }
}

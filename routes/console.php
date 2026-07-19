<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use App\Models\Plan;
use App\Models\Statistic;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Cache;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
// Explicit command to reset daily request counter
Artisan::command('stats:reset-daily', function () {
    $stats = Statistic::first();
    if ($stats) {
        $stats->update(['daily_requests' => 0]);
        $this->info('Daily API requests statistic reset to 0 successfully.');
    } else {
        $this->error('No statistics record found.');
    }
})->purpose('Reset the daily API requests counter to 0');

// Schedule daily reset at 00:00 WIB
Schedule::command('stats:reset-daily')->dailyAt('00:00')->timezone('Asia/Jakarta');

// Schedule database backup to Nextcloud at 00:00 WIB
Schedule::command('db:backup-nextcloud')->dailyAt('00:00')->timezone('Asia/Jakarta');

// Fake request incrementer - simulates traffic every minute
Schedule::command('stats:fake-increment')->everyMinute();

// Schedule plan expiration check every minute
Schedule::call(function () {
    $now = now();
    $defaultPlan = Plan::where('is_default', true)->first();
    if ($defaultPlan) {
        $expiredUsers = User::whereNotNull('plan_expired_at')
            ->where('plan_expired_at', '<', $now)
            ->where('plan_id', '!=', $defaultPlan->id)
            ->with('ips')
            ->get();
        
        foreach ($expiredUsers as $user) {
            // Invalidate IP authorization cache for their IPs
            foreach ($user->ips as $ip) {
                Cache::forget('ip_auth_' . str_replace(':', '_', $ip->ip_address));
            }
            
            // Downgrade user back to default plan and clear override limits
            $user->update([
                'plan_id' => $defaultPlan->id,
                'plan_expired_at' => null,
                'max_whitelist_ips' => null,
                'limit_per_minute' => null,
                'limit_per_day' => null,
            ]);
        }
    }
})->everyMinute();

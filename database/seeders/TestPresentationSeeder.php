<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Plan;
use App\Models\UserIp;
use App\Models\BlacklistedIp;
use App\Models\BackendConfig;
use App\Models\Statistic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TestPresentationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Ensure/Create default plan (Free Plan)
        $defaultPlan = Plan::where('is_default', true)->first();
        if (!$defaultPlan) {
            $defaultPlan = Plan::create([
                'name' => 'Free Plan',
                'price' => 0,
                'duration_type' => 'lifetime',
                'duration_value' => null,
                'max_whitelist_ips' => 2,
                'limit_per_minute' => 60,
                'limit_per_day' => 1000,
                'is_default' => true,
            ]);
        }

        // Seed Premium Plans
        $premiumPlans = [
            [
                'name' => 'Bronze Plan',
                'price' => 15000,
                'duration_type' => 'days',
                'duration_value' => 30,
                'max_whitelist_ips' => 5,
                'limit_per_minute' => 200,
                'limit_per_day' => 10000,
                'is_default' => false,
            ],
            [
                'name' => 'Silver Plan',
                'price' => 50000,
                'duration_type' => 'days',
                'duration_value' => 30,
                'max_whitelist_ips' => 15,
                'limit_per_minute' => 1000,
                'limit_per_day' => 50000,
                'is_default' => false,
            ],
            [
                'name' => 'Gold Plan',
                'price' => 100000,
                'duration_type' => 'days',
                'duration_value' => 30,
                'max_whitelist_ips' => 30,
                'limit_per_minute' => 3000,
                'limit_per_day' => 250000,
                'is_default' => false,
            ],
            [
                'name' => 'Diamond Plan',
                'price' => 250000,
                'duration_type' => 'days',
                'duration_value' => 30,
                'max_whitelist_ips' => 100,
                'limit_per_minute' => 10000,
                'limit_per_day' => 1000000,
                'is_default' => false,
            ],
        ];

        $planInstances = [$defaultPlan];
        foreach ($premiumPlans as $p) {
            $planInstances[] = Plan::firstOrCreate(['name' => $p['name']], $p);
        }

        // 2. Ensure Admin User exists with password "password"
        $admin = User::where('role', 1)->first();
        if ($admin) {
            $admin->update([
                'password' => Hash::make('password'),
            ]);
        } else {
            $admin = User::create([
                'username' => 'admin',
                'email' => 'admin@example.com',
                'phone' => '08123456789',
                'password' => Hash::make('password'),
                'role' => 1,
                'email_verified_at' => now(),
            ]);
        }

        // 3. Seed 35 regular Users with password "password" to test user pagination
        $regions = ['Jakarta', 'Bandung', 'Surabaya', 'Medan', 'Makassar', 'Semarang', 'Yogyakarta'];
        $domains = ['gmail.com', 'yahoo.com', 'outlook.com', 'ryzumi.moe', 'shirakami.in'];

        for ($i = 1; $i <= 35; $i++) {
            $username = "user" . str_pad($i, 2, '0', STR_PAD_LEFT);
            $email = "{$username}@" . $domains[array_rand($domains)];
            $phone = '08' . mt_rand(1000000000, 9999999999);
            
            // Random plan selection
            $selectedPlan = $planInstances[array_rand($planInstances)];
            $isSuspended = ($i % 8 === 0); // Suspend every 8th user for visual variety
            
            $user = User::firstOrCreate(
                ['username' => $username],
                [
                    'email' => $email,
                    'phone' => $phone,
                    'password' => Hash::make('password'),
                    'role' => 2,
                    'plan_id' => $selectedPlan->id,
                    'plan_expired_at' => $selectedPlan->is_default ? null : now()->addDays(mt_rand(1, 30)),
                    'email_verified_at' => now(),
                    'is_suspended' => $isSuspended,
                    'suspended_note' => $isSuspended ? 'TOS violation - endpoint abuse detected' : null,
                ]
            );

            // 4. Seed Whitelisted IPs for this user
            $ipCount = mt_rand(1, 3);
            for ($j = 1; $j <= $ipCount; $j++) {
                $ipAddress = mt_rand(1, 254) . '.' . mt_rand(0, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(1, 254);
                UserIp::firstOrCreate(
                    ['ip_address' => $ipAddress],
                    [
                        'user_id' => $user->id,
                        'label' => 'Server ' . $regions[array_rand($regions)] . ' #' . $j,
                    ]
                );
            }
        }

        // Add some whitelisted IPs to Admin for testing too
        for ($j = 1; $j <= 2; $j++) {
            $ipAddress = '192.168.1.' . mt_rand(2, 254);
            UserIp::firstOrCreate(
                ['ip_address' => $ipAddress],
                [
                    'user_id' => $admin->id,
                    'label' => 'Admin Localhost #' . $j,
                ]
            );
        }

        // 5. Seed 25 Blacklisted IPs to test blacklist pagination (renders 10 per page, so 25 IPs = 3 pages)
        $blacklistReasons = [
            'API Abuse - Rate Limit exceeded consistently',
            'SQL Injection attempt detected',
            'DDoS attack simulation source',
            'Unauthorized key access pattern',
            'Bot scraping endpoints without permission',
            'Spamming POST requests',
        ];

        for ($i = 1; $i <= 25; $i++) {
            $ipAddress = mt_rand(100, 200) . '.' . mt_rand(50, 150) . '.' . mt_rand(0, 255) . '.' . mt_rand(1, 254);
            BlacklistedIp::firstOrCreate(
                ['ip_address' => $ipAddress],
                [
                    'reason' => $blacklistReasons[array_rand($blacklistReasons)],
                ]
            );
        }

        // 6. Seed 15 Backend Nodes (Configs) to test node config pagination
        $nodeLocations = [
            ['name' => 'SG-Core-01', 'region' => 'Singapore (SG)'],
            ['name' => 'SG-Core-02', 'region' => 'Singapore (SG)'],
            ['name' => 'ID-JKT-01', 'region' => 'Jakarta (ID)'],
            ['name' => 'ID-JKT-02', 'region' => 'Jakarta (ID)'],
            ['name' => 'US-East-01', 'region' => 'N. Virginia (US)'],
            ['name' => 'US-West-01', 'region' => 'Oregon (US)'],
            ['name' => 'EU-West-01', 'region' => 'Frankfurt (DE)'],
            ['name' => 'EU-Central-01', 'region' => 'Amsterdam (NL)'],
            ['name' => 'JP-TYO-01', 'region' => 'Tokyo (JP)'],
            ['name' => 'JP-OSA-01', 'region' => 'Osaka (JP)'],
            ['name' => 'HK-Core-01', 'region' => 'Hong Kong (HK)'],
            ['name' => 'AU-SYD-01', 'region' => 'Sydney (AU)'],
            ['name' => 'IN-BOM-01', 'region' => 'Mumbai (IN)'],
            ['name' => 'BR-SAO-01', 'region' => 'Sao Paulo (BR)'],
            ['name' => 'ZA-JNB-01', 'region' => 'Johannesburg (ZA)'],
        ];

        foreach ($nodeLocations as $idx => $node) {
            BackendConfig::firstOrCreate(
                ['name' => $node['name']],
                [
                    'region' => $node['region'],
                    'api_url' => 'https://api-' . strtolower($node['name']) . '.ryzumi.moe',
                    'api_key' => 'ryzumi_' . Str::random(32),
                    'is_active' => ($idx % 5 !== 0), // Set some nodes as inactive for visual testing
                ]
            );
        }

        // 7. Ensure Statistics exist
        Statistic::firstOrCreate([], [
            'total_requests' => 125430,
            'daily_requests' => 1204,
            'total_endpoints' => 48,
        ]);
    }
}

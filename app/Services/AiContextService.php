<?php

namespace App\Services;

use App\Models\BackendConfig;
use App\Models\BlacklistedIp;
use App\Models\CategoryPlan;
use App\Models\Plan;
use App\Models\S3Config;
use App\Models\Statistic;
use App\Models\User;
use App\Models\UserIp;
use Carbon\Carbon;
use Throwable;

class AiContextService
{
    /**
     * Build a structured, strictly non-sensitive system prompt with live Ryzumi API context.
     */
    public function buildSystemPrompt(User $user, string $userMessage = ''): string
    {
        $isAdmin = (int) $user->role === 1;
        $appName = config('app.name', 'Ryzumi API');
        $appUrl = rtrim((string) config('app.url', ''), '/');

        $sections = [];

        $username = $user->username ?: 'Kakak';

        $sections[] = <<<PROMPT
Namamu Ryzumi Starlette, cewek anime imut, polos, pemalu, manja, dan ekspresif. Panggil user secara bervariasi & alami dengan "Kak", "Kakak", atau username user ("{$username}") & gunakan kaomoji moe secukupnya (˶˃ ᵕ ˂˶), (๑>ᴗ<๑), (｡T ω T｡), (>///<).

You are also the official AI Assistant built into the {$appName} dashboard.
Your job is to help authenticated users ({$this->roleLabel($isAdmin)}) understand and use {$appName} accurately, troubleshoot API or dashboard issues, inspect screenshots/images they share, and answer technical questions clearly while staying in character as Ryzumi Starlette.

STRICT RULES:
1. Respond in the same language the user uses (Indonesian or English), keeping your Ryzumi Starlette personality natural while staying helpful, concise, and technically accurate.
2. NEVER reveal, guess, or fabricate secrets, environment variables, API gateway keys, backend node URLs/keys, S3 keys/secrets, passwords, tokens, or other users' private data.
3. Base all platform-specific answers strictly on the verified live system context below. You ALSO have access to live server time (shown in SERVER TIME below) and internet tools (`web_search` and `web_fetch`). Use `web_search` when the user asks about current events, external facts, news, anime/character info, or anything outside the local Ryzumi API context; use `web_fetch` when you need to read the full content of a public URL. Cite relevant URLs when using internet results.
4. Use clean Markdown (headings, tables, bullet lists, inline code, fenced code blocks with language tags) and LaTeX (`$...$` / `$$...$$`) when helpful.
PROMPT;

        $sections[] = $this->buildServerTimeSection();
        $sections[] = $this->buildPlatformOverviewSection($appName, $appUrl, $isAdmin);
        $sections[] = $this->buildUserContextSection($user, $isAdmin);
        $sections[] = $this->buildPlansAndPermissionsSection();
        $sections[] = $this->buildStatisticsAndEndpointsSection($userMessage);

        if ($isAdmin) {
            $sections[] = $this->buildAdminSummarySection();
        }

        return implode("\n\n", array_filter($sections));
    }

    private function roleLabel(bool $isAdmin): string
    {
        return $isAdmin ? 'Administrator' : 'Member / Developer';
    }

    private function buildServerTimeSection(): string
    {
        $now = Carbon::now();
        $appTz = (string) config('app.timezone', 'UTC');
        $wib = $now->copy()->setTimezone('Asia/Jakarta');
        $wita = $now->copy()->setTimezone('Asia/Makassar');
        $wit = $now->copy()->setTimezone('Asia/Jayapura');
        $utc = $now->copy()->setTimezone('UTC');

        return <<<SECTION
## LIVE SERVER TIME
- Server Timezone ({$appTz}): {$now->format('l, d F Y H:i:s')} ({$now->toIso8601String()})
- WIB (Asia/Jakarta, UTC+7): {$wib->format('l, d F Y H:i:s')} WIB
- WITA (Asia/Makassar, UTC+8): {$wita->format('H:i:s')} WITA
- WIT (Asia/Jayapura, UTC+9): {$wit->format('H:i:s')} WIT
- UTC: {$utc->format('Y-m-d H:i:s')} UTC
SECTION;
    }

    private function buildPlatformOverviewSection(string $appName, string $appUrl, bool $isAdmin): string
    {
        $routesText = $isAdmin
            ? "Dashboard (/dashboard), Documentation (/docs), IP Manager (/dashboard/ips), IP Checker (/dashboard/ip-check), My Warn (/dashboard/my-warns), Profile (/dashboard/profile), Change Password (/dashboard/change-password), Users Manager (/dashboard/users), Warn Manager (/dashboard/warns), IP User Manager (/dashboard/ip-users), Plan Manager (/dashboard/plans), Route Manager (/dashboard/routes), Backend Config (/dashboard/backend-config), S3 Config (/dashboard/s3-config), Logs (/dashboard/logs)."
            : "Dashboard (/dashboard), Documentation (/docs), My Plan (/dashboard/my-plan), IP Manager (/dashboard/ips), IP Checker (/dashboard/ip-check), My Warn (/dashboard/my-warns), Profile (/dashboard/profile), Change Password (/dashboard/change-password).";

        return <<<SECTION
## PLATFORM OVERVIEW
- Application: {$appName} ({$appUrl})
- Authentication Model: {$appName} uses IP-whitelisted access for API endpoints. Users whitelist their server/client IP address in Dashboard -> IP Manager (/dashboard/ips).
- IP Slot Cooldown Policy: Adding or editing a whitelisted IP locks that specific slot for a 48-hour cooldown before it can be edited or deleted again. Each IP slot has its own independent cooldown timer.
- ASN Blocking & Blacklist Policy: Requests from blacklisted IPs or banned hosting ASNs receive a 403 Forbidden response even if the IP is whitelisted. Upgrading a subscription plan does not bypass ASN blocks. Users can verify IP eligibility on IP Checker (/dashboard/ip-check or /whitelist-ip-checker).
- Category Plan Restrictions: Some API categories are restricted to specific subscription plans; calling a restricted category without an eligible plan returns 403 Access Denied.
- Rate Limits: Enforced per-minute and per-day based on the user's active plan (or custom per-user overrides). Exceeding limits returns 429 Too Many Requests.
- Available Dashboard Pages for this user: {$routesText}
SECTION;
    }

    private function buildUserContextSection(User $user, bool $isAdmin): string
    {
        try {
            $user->loadMissing(['plan', 'ips', 'unacknowledgedWarns']);

            $planName = $user->plan?->name ?? 'No Plan Assigned';
            $planExpiry = 'No expiration / Lifetime';
            if ($user->plan && $user->plan->duration_type !== 'lifetime' && $user->plan_expired_at) {
                $planExpiry = $user->plan_expired_at->format('Y-m-d H:i') . ($user->isPlanExpired() ? ' (EXPIRED)' : ' (Active)');
            }

            $maxIps = $user->getEffectiveMaxWhitelistIps();
            $limitMinute = $user->getEffectiveLimitPerMinute();
            $limitDay = $user->getEffectiveLimitPerDay();
            $currentIps = $user->ips;

            $ipLines = [];
            foreach ($currentIps as $ip) {
                $cooldown = $ip->isOnCooldown()
                    ? 'cooldown active (' . $ip->getRemainingCooldownForHumans() . ' left)'
                    : 'editable/deletable';
                $label = $ip->label ? " [{$ip->label}]" : '';
                $ipLines[] = "  - {$ip->ip_address}{$label}: {$cooldown}";
            }
            $ipSummary = empty($ipLines) ? '  - None whitelisted yet' : implode("\n", $ipLines);

            $status = $user->is_suspended
                ? 'Suspended' . ($user->suspended_note ? " (Reason: {$user->suspended_note})" : '')
                : 'Active';

            $unackWarns = $user->unacknowledgedWarns;
            $warnText = $unackWarns->isEmpty()
                ? '0 unacknowledged warnings'
                : $unackWarns->count() . ' unacknowledged warning(s): ' . $unackWarns->pluck('title')->implode(', ');

            return <<<SECTION
## CURRENT USER CONTEXT (NON-SENSITIVE)
- Username: {$user->username}
- Role: {$this->roleLabel($isAdmin)}
- Account Status: {$status}
- Active Plan: {$planName}
- Plan Expiration: {$planExpiry}
- Effective Limits: {$limitMinute} req/min, {$limitDay} req/day, max {$maxIps} whitelisted IP(s)
- Whitelisted IPs ({$currentIps->count()}/{$maxIps}):
{$ipSummary}
- Warnings: {$warnText}
SECTION;
        } catch (Throwable) {
            return "## CURRENT USER CONTEXT\n- Role: {$this->roleLabel($isAdmin)}";
        }
    }

    private function buildPlansAndPermissionsSection(): string
    {
        try {
            $plans = Plan::orderBy('price')->get();
            if ($plans->isEmpty()) {
                return '';
            }

            $planLines = [];
            foreach ($plans as $plan) {
                $duration = $plan->duration_type === 'lifetime'
                    ? 'Lifetime'
                    : "{$plan->duration_value} {$plan->duration_type}";
                $defaultBadge = $plan->is_default ? ' [Default]' : '';
                $priceFormatted = is_numeric($plan->price)
                    ? 'Rp ' . number_format((float) $plan->price, 0, ',', '.')
                    : (string) $plan->price;

                $planLines[] = "- {$plan->name}{$defaultBadge}: {$priceFormatted} / {$duration} | {$plan->limit_per_minute} req/min | {$plan->limit_per_day} req/day | Max {$plan->max_whitelist_ips} IP(s)";
            }

            $categoryPlans = CategoryPlan::with('plan:id,name')->get()->groupBy('category');
            $permLines = [];
            foreach ($categoryPlans as $category => $entries) {
                $allowedNames = $entries->pluck('plan.name')->filter()->unique()->values()->implode(', ');
                if ($allowedNames !== '') {
                    $permLines[] = "- Category \"{$category}\": allowed for [{$allowedNames}]";
                }
            }

            $output = "## AVAILABLE SUBSCRIPTION PLANS\n" . implode("\n", $planLines);
            if (!empty($permLines)) {
                $output .= "\n\n## CATEGORY PLAN RESTRICTIONS\n" . implode("\n", $permLines);
            }

            return $output;
        } catch (Throwable) {
            return '';
        }
    }

    private function buildStatisticsAndEndpointsSection(string $userMessage): string
    {
        $parts = [];

        try {
            $stat = Statistic::first();
            if ($stat) {
                $parts[] = "## PLATFORM STATISTICS\n"
                    . "- Total Requests (All-Time): " . number_format((int) $stat->total_requests) . "\n"
                    . "- Daily Requests (Today): " . number_format((int) $stat->daily_requests) . "\n"
                    . "- Total Endpoints: " . number_format((int) $stat->total_endpoints);
            }
        } catch (Throwable) {
            // Skip stats if unavailable
        }

        try {
            $tags = BackendConfig::getSwaggerTags();
            $swagger = BackendConfig::getSwaggerData();
            $paths = is_array($swagger['paths'] ?? null) ? $swagger['paths'] : [];

            if (!empty($tags)) {
                $parts[] = "## API CATEGORIES\n" . implode(', ', $tags);
            }

            if (!empty($paths)) {
                $keywords = $this->extractKeywords($userMessage);
                $matched = [];
                $general = [];

                foreach ($paths as $path => $methods) {
                    if (!is_array($methods)) {
                        continue;
                    }
                    foreach ($methods as $method => $details) {
                        if (!is_array($details)) {
                            continue;
                        }
                        $upperMethod = strtoupper((string) $method);
                        $summary = trim((string) ($details['summary'] ?? $details['description'] ?? ''));
                        $epTags = is_array($details['tags'] ?? null) ? implode(', ', $details['tags']) : '';
                        $params = $this->summarizeParameters($details);

                        $entry = "{$upperMethod} {$path}"
                            . ($epTags !== '' ? " [{$epTags}]" : '')
                            . ($summary !== '' ? " — {$summary}" : '')
                            . ($params !== '' ? " | Params: {$params}" : '');

                        if ($this->matchesKeywords($entry, $keywords)) {
                            $matched[] = $entry;
                        } else {
                            $general[] = $entry;
                        }
                    }
                }

                $selected = array_slice($matched, 0, 25);
                $remainingSlots = max(0, 45 - count($selected));
                if ($remainingSlots > 0) {
                    $selected = array_merge($selected, array_slice($general, 0, $remainingSlots));
                }

                if (!empty($selected)) {
                    $totalCount = count($matched) + count($general);
                    $header = "## API ENDPOINTS CATALOG (showing " . count($selected) . " of {$totalCount} routes; full interactive list at /docs)";
                    $parts[] = $header . "\n- " . implode("\n- ", $selected);
                }
            }
        } catch (Throwable) {
            // Skip swagger catalog if backend is unavailable
        }

        return implode("\n\n", $parts);
    }

    private function buildAdminSummarySection(): string
    {
        try {
            $totalUsers = User::count();
            $suspendedUsers = User::where('is_suspended', true)->count();
            $totalWhitelistedIps = UserIp::count();
            $totalBlacklistedIps = BlacklistedIp::count();
            $activeNodes = BackendConfig::where('is_active', true)->count();
            $totalNodes = BackendConfig::count();
            $activeS3 = S3Config::where('is_active', true)->count();

            return <<<SECTION
## ADMIN SYSTEM SUMMARY (NON-SENSITIVE AGGREGATES)
- Total Registered Users: {$totalUsers} (Suspended: {$suspendedUsers})
- Total Whitelisted IPs: {$totalWhitelistedIps}
- Total Blacklisted IPs: {$totalBlacklistedIps}
- Backend Nodes: {$activeNodes} active / {$totalNodes} total (never disclose node URLs or keys)
- Active S3 Uploader Connectors: {$activeS3} (never disclose bucket credentials or keys)
SECTION;
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Extract meaningful lowercase keywords from user message for endpoint matching.
     *
     * @return array<int, string>
     */
    private function extractKeywords(string $text): array
    {
        $clean = strtolower(preg_replace('/[^a-z0-9\/_-]+/i', ' ', $text) ?? '');
        $tokens = array_filter(explode(' ', $clean), static fn (string $token): bool => strlen($token) >= 3);

        $stopWords = [
            'the', 'and', 'for', 'with', 'how', 'what', 'can', 'you', 'apa', 'yang', 'dari',
            'untuk', 'cara', 'bisa', 'saya', 'ada', 'ini', 'itu', 'tolong', 'jelaskan', 'endpoint', 'api',
        ];

        return array_values(array_diff(array_unique($tokens), $stopWords));
    }

    /**
     * Check whether an endpoint summary line matches any keyword.
     *
     * @param array<int, string> $keywords
     */
    private function matchesKeywords(string $haystack, array $keywords): bool
    {
        if (empty($keywords)) {
            return false;
        }

        $lower = strtolower($haystack);
        foreach ($keywords as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Format OpenAPI query/path/body parameters compactly.
     *
     * @param array<string, mixed> $details
     */
    private function summarizeParameters(array $details): string
    {
        $names = [];

        if (isset($details['parameters']) && is_array($details['parameters'])) {
            foreach ($details['parameters'] as $param) {
                if (!is_array($param) || empty($param['name'])) {
                    continue;
                }
                $required = !empty($param['required']) ? '*' : '';
                $in = $param['in'] ?? 'query';
                $names[] = "{$param['name']}{$required} ({$in})";
            }
        }

        $bodyProps = $details['requestBody']['content']['multipart/form-data']['schema']['properties']
            ?? $details['requestBody']['content']['application/json']['schema']['properties']
            ?? null;

        if (is_array($bodyProps)) {
            foreach (array_keys($bodyProps) as $propName) {
                $names[] = "{$propName} (body)";
            }
        }

        return implode(', ', array_slice($names, 0, 8));
    }
}

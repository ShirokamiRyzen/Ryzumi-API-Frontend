# Graph Report - Ryzumi-API-Frontend  (2026-07-25)

## Corpus Check
- 138 files · ~107,889 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 483 nodes · 536 edges · 114 communities (82 shown, 32 thin omitted)
- Extraction: 95% EXTRACTED · 5% INFERRED · 0% AMBIGUOUS · INFERRED: 28 edges (avg confidence: 0.77)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `42087c10`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- composer.json
- Illuminate\Database\Eloquent\Model
- User
- BackendConfig
- scripts
- devDependencies
- seasonal-overlay.js
- anti-debugger.js
- BackupDatabase
- AppServiceProvider
- plans/⚡index.blade.php
- users/⚡index.blade.php
- tailwind.blade.php
- app.blade.php
- ips/⚡index.blade.php
- bootstrap.blade.php
- dashboard.blade.php
- routes/⚡index.blade.php
- simple-bootstrap.blade.php
- simple-tailwind.blade.php
- s3/⚡index.blade.php
- configs/⚡index.blade.php
- ip-users/⚡index.blade.php
- auth.forgot-password
- auth.login
- auth.register
- auth.reset-password
- dashboards.change-password
- dashboards.configs.index
- dashboards.homes.index
- dashboards.ip-users.index
- dashboards.ips.index
- dashboards.logs.index
- dashboards.plans.index
- dashboards.plans.my-plan
- dashboards.profile
- dashboards.routes.index
- dashboards.s3.index
- dashboards.services.index
- dashboards.users.add
- dashboards.users.edit
- dashboards.users.index
- home
- resendVerification
- ip-check/⚡index.blade.php
- logs/⚡index.blade.php
- ip-check/index.blade.php
- ip-check.blade.php
- docs.blade.php
- Ryzumi API Gateway & Subscription Frontend
- RedirectIfSuspended.php
- rules/graphify.md
- workflows/graphify.md

## God Nodes (most connected - your core abstractions)
1. `BackendConfig` - 16 edges
2. `User` - 16 edges
3. `ProxyController` - 14 edges
4. `require-dev` - 9 edges
5. `scripts` - 9 edges
6. `Plan` - 8 edges
7. `Ryzumi API Gateway & Subscription Frontend` - 8 edges
8. `UserIp` - 7 edges
9. `require` - 7 edges
10. `setup` - 7 edges

## Surprising Connections (you probably didn't know these)
- `ProxyController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Api/ProxyController.php → app/Http/Controllers/Controller.php
- `PaymentController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Api/PaymentController.php → app/Http/Controllers/Controller.php
- `HomeController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/HomeController.php → app/Http/Controllers/Controller.php
- `AntiDebuggerMiddlewareTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Unit/AntiDebuggerMiddlewareTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (114 total, 32 thin omitted)

### Community 0 - "composer.json"
Cohesion: 0.04
Nodes (44): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+36 more)

### Community 1 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.11
Nodes (12): PaymentController, Controller, HomeController, BlacklistedIp, CategoryPlan, Plan, Statistic, UserIp (+4 more)

### Community 2 - "User"
Cohesion: 0.09
Nodes (11): User, UserFactory, DatabaseSeeder, Illuminate\Contracts\Auth\MustVerifyEmail, Illuminate\Database\Console\Seeds\WithoutModelEvents, Illuminate\Database\Eloquent\Factories\Factory, Illuminate\Database\Eloquent\Factories\HasFactory, Illuminate\Database\Seeder (+3 more)

### Community 3 - "BackendConfig"
Cohesion: 0.23
Nodes (6): ProxyController, BackendConfig, S3Config, Illuminate\Http\JsonResponse, Illuminate\Http\Request, Illuminate\Http\Response

### Community 4 - "scripts"
Cohesion: 0.08
Nodes (26): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+18 more)

### Community 5 - "devDependencies"
Cohesion: 0.10
Nodes (19): concurrently, fontaine, laravel-vite-plugin, devDependencies, concurrently, fontaine, laravel-vite-plugin, tailwindcss (+11 more)

### Community 6 - "seasonal-overlay.js"
Cohesion: 0.19
Nodes (9): animate(), handleMouseLeave(), handleMouseMove(), handleVisibilityChange(), init(), Petal, resize(), Snowflake (+1 more)

### Community 7 - "anti-debugger.js"
Cohesion: 0.36
Nodes (11): blockContextAndKeys(), blockDynamicCodeExecution(), currentDiffs(), hardenAgainstInjectedDevtools(), init(), isDockedDevtoolsOpen(), setupConsoleGetterTrap(), setupDebuggerPulse() (+3 more)

### Community 8 - "BackupDatabase"
Cohesion: 0.33
Nodes (3): BackupDatabase, FakeRequestIncrementer, Illuminate\Console\Command

### Community 10 - "plans/⚡index.blade.php"
Cohesion: 0.33
Nodes (5): editPlan({{ $plan->id }}), resetPlanFields, resetUserFields, setTab(, selectUserForPlan({{ $user->id }})

### Community 11 - "users/⚡index.blade.php"
Cohesion: 0.40
Nodes (4): cancelSuspend, confirmSuspend, startSuspend({{ $usr->id }}), unsuspendUser({{ $usr->id }})

### Community 12 - "tailwind.blade.php"
Cohesion: 0.40
Nodes (4): gotoPage(1, , gotoPage({{ $paginator->lastPage() }}, , nextPage(, previousPage(

### Community 14 - "app.blade.php"
Cohesion: 0.33
Nodes (5): partials.footer, partials.greeting, partials.header, partials.anti-debugger, partials.theme-init

### Community 15 - "ips/⚡index.blade.php"
Cohesion: 0.40
Nodes (4): cancelEdit, useCurrentIp, saveEdit, startEdit({{ $ip->id }})

### Community 16 - "bootstrap.blade.php"
Cohesion: 0.50
Nodes (3): gotoPage({{ $page }}, , nextPage(, previousPage(

### Community 17 - "dashboard.blade.php"
Cohesion: 0.40
Nodes (4): partials.dashboards.header, partials.dashboards.sidebar, partials.anti-debugger, partials.theme-init

### Community 18 - "routes/⚡index.blade.php"
Cohesion: 0.50
Nodes (3): refreshRouteCache, cancelEdit, selectCategory(

### Community 19 - "simple-bootstrap.blade.php"
Cohesion: 0.50
Nodes (3): nextPage(, previousPage(, setPage(

### Community 20 - "simple-tailwind.blade.php"
Cohesion: 0.50
Nodes (3): nextPage(, previousPage(, setPage(

### Community 110 - "Ryzumi API Gateway & Subscription Frontend"
Cohesion: 0.10
Nodes (19): 1. Clone the Repository, 1. Fallback Day-Rollover Check, 1. Konfigurasi Environment (`.env`), 2. Install PHP & Node.js Dependencies, 2. Recommended Production Cron (Every Minute), 2. Uji Coba Backup Manual, 3. Alternative Explicit Daily Reset & Backup Cron (00:00 Execution), 3. Environment Configuration (+11 more)

### Community 111 - "RedirectIfSuspended.php"
Cohesion: 0.13
Nodes (8): AntiDebuggerMiddleware, ForcePasswordChange, RedirectIfSuspended, Closure, Illuminate\Foundation\Testing\TestCase, Symfony\Component\HttpFoundation\Response, TestCase, AntiDebuggerMiddlewareTest

## Knowledge Gaps
- **147 isolated node(s):** `$schema`, `name`, `type`, `description`, `laravel` (+142 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **32 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `scripts` connect `scripts` to `composer.json`?**
  _High betweenness centrality (0.012) - this node is a cross-community bridge._
- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Model`?**
  _High betweenness centrality (0.011) - this node is a cross-community bridge._
- **Why does `BackendConfig` connect `BackendConfig` to `Illuminate\Database\Eloquent\Model`, `User`?**
  _High betweenness centrality (0.009) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `User` (e.g. with `.handleCallback()` and `.run()`) actually correct?**
  _`User` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `$schema`, `name`, `type` to the rest of the system?**
  _147 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.044444444444444446 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Database\Eloquent\Model` be split into smaller, more focused modules?**
  _Cohesion score 0.10526315789473684 - nodes in this community are weakly interconnected._
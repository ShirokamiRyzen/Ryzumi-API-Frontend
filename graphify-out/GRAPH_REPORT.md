# Graph Report - Ryzumi-API-Frontend  (2026-08-18)

## Corpus Check
- 155 files · ~140,448 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 562 nodes · 625 edges · 123 communities (89 shown, 34 thin omitted)
- Extraction: 95% EXTRACTED · 5% INFERRED · 0% AMBIGUOUS · INFERRED: 29 edges (avg confidence: 0.77)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `7aeca339`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- composer.json
- Illuminate\Http\Request
- User
- scripts
- Illuminate\Database\Eloquent\Model
- 2. Standard Workflow for Adding New Features
- devDependencies
- Ryzumi API Gateway & Subscription Frontend
- seasonal-overlay.js
- anti-debugger.js
- BackupDatabase
- AppServiceProvider
- plans/⚡index.blade.php
- app.blade.php
- users/⚡index.blade.php
- tailwind.blade.php
- dashboard.blade.php
- ips/⚡index.blade.php
- bootstrap.blade.php
- routes/⚡index.blade.php
- simple-bootstrap.blade.php
- simple-tailwind.blade.php
- s3/⚡index.blade.php
- configs/⚡index.blade.php
- ip-users/⚡index.blade.php
- rules/graphify.md
- workflows/graphify.md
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
- docs.blade.php
- ip-check.blade.php
- Website Design System & Theme Conventions
- TestCase
- ⚡my-warn.blade.php
- warns/⚡index.blade.php
- acknowledge({{ $activeWarn->id }})
- dashboards.warns.index
- dashboards.warns.my-warn

## God Nodes (most connected - your core abstractions)
1. `User` - 18 edges
2. `BackendConfig` - 16 edges
3. `ProxyController` - 14 edges
4. `UserIp` - 10 edges
5. `require-dev` - 9 edges
6. `scripts` - 9 edges
7. `Website Design System & Theme Conventions` - 9 edges
8. `Plan` - 8 edges
9. `Ryzumi API Gateway & Subscription Frontend` - 8 edges
10. `Controller` - 7 edges

## Surprising Connections (you probably didn't know these)
- `ProxyController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Api/ProxyController.php → app/Http/Controllers/Controller.php
- `LanguageController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/LanguageController.php → app/Http/Controllers/Controller.php
- `PaymentController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Api/PaymentController.php → app/Http/Controllers/Controller.php
- `HomeController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/HomeController.php → app/Http/Controllers/Controller.php
- `AntiDebuggerMiddlewareTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Unit/AntiDebuggerMiddlewareTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (123 total, 34 thin omitted)

### Community 0 - "composer.json"
Cohesion: 0.04
Nodes (44): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+36 more)

### Community 1 - "Illuminate\Http\Request"
Cohesion: 0.11
Nodes (14): ProxyController, LanguageController, AntiDebuggerMiddleware, ForcePasswordChange, RedirectIfSuspended, SetLocale, BackendConfig, S3Config (+6 more)

### Community 2 - "User"
Cohesion: 0.07
Nodes (12): User, UserWarn, UserFactory, DatabaseSeeder, Illuminate\Contracts\Auth\MustVerifyEmail, Illuminate\Database\Console\Seeds\WithoutModelEvents, Illuminate\Database\Eloquent\Factories\Factory, Illuminate\Database\Eloquent\Factories\HasFactory (+4 more)

### Community 3 - "scripts"
Cohesion: 0.08
Nodes (26): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+18 more)

### Community 4 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.09
Nodes (12): PaymentController, Controller, HomeController, BlacklistedIp, CategoryPlan, Plan, Statistic, UserIp (+4 more)

### Community 5 - "2. Standard Workflow for Adding New Features"
Cohesion: 0.17
Nodes (11): 1. Directory Structure & Layer Responsibilities, 2. Standard Workflow for Adding New Features, 3. Maintenance & Refactoring Guidelines, 4. Maintenance Checklist for AI Agents, Project Architecture & Maintainability Conventions, Step 1: Define Named Route in `routes/web.php`, Step 2: Create View File under `resources/views/`, Step 3: Modularize View Components (+3 more)

### Community 6 - "devDependencies"
Cohesion: 0.10
Nodes (19): concurrently, fontaine, laravel-vite-plugin, devDependencies, concurrently, fontaine, laravel-vite-plugin, tailwindcss (+11 more)

### Community 7 - "Ryzumi API Gateway & Subscription Frontend"
Cohesion: 0.10
Nodes (19): 1. Clone the Repository, 1. Fallback Day-Rollover Check, 1. Konfigurasi Environment (`.env`), 2. Install PHP & Node.js Dependencies, 2. Recommended Production Cron (Every Minute), 2. Uji Coba Backup Manual, 3. Alternative Explicit Daily Reset & Backup Cron (00:00 Execution), 3. Environment Configuration (+11 more)

### Community 8 - "seasonal-overlay.js"
Cohesion: 0.19
Nodes (9): animate(), handleMouseLeave(), handleMouseMove(), handleVisibilityChange(), init(), Petal, resize(), Snowflake (+1 more)

### Community 9 - "anti-debugger.js"
Cohesion: 0.36
Nodes (11): blockContextAndKeys(), blockDynamicCodeExecution(), currentDiffs(), hardenAgainstInjectedDevtools(), init(), isDockedDevtoolsOpen(), setupConsoleGetterTrap(), setupDebuggerPulse() (+3 more)

### Community 10 - "BackupDatabase"
Cohesion: 0.33
Nodes (3): BackupDatabase, FakeRequestIncrementer, Illuminate\Console\Command

### Community 12 - "plans/⚡index.blade.php"
Cohesion: 0.33
Nodes (5): editPlan({{ $plan->id }}), resetPlanFields, resetUserFields, setTab(, selectUserForPlan({{ $user->id }})

### Community 13 - "app.blade.php"
Cohesion: 0.33
Nodes (5): partials.footer, partials.greeting, partials.header, partials.anti-debugger, partials.theme-init

### Community 14 - "users/⚡index.blade.php"
Cohesion: 0.25
Nodes (7): cancelSuspend, cancelWarn, confirmSuspend, confirmWarn, startSuspend({{ $usr->id }}), startWarn({{ $usr->id }}), unsuspendUser({{ $usr->id }})

### Community 15 - "tailwind.blade.php"
Cohesion: 0.40
Nodes (4): gotoPage(1, , gotoPage({{ $paginator->lastPage() }}, , nextPage(, previousPage(

### Community 16 - "dashboard.blade.php"
Cohesion: 0.33
Nodes (5): dashboards.warns.popup, partials.dashboards.header, partials.dashboards.sidebar, partials.anti-debugger, partials.theme-init

### Community 17 - "ips/⚡index.blade.php"
Cohesion: 0.40
Nodes (4): cancelEdit, startEdit({{ $ip->id }}), useCurrentIp, useCurrentIpForEdit

### Community 18 - "bootstrap.blade.php"
Cohesion: 0.50
Nodes (3): gotoPage({{ $page }}, , nextPage(, previousPage(

### Community 19 - "routes/⚡index.blade.php"
Cohesion: 0.50
Nodes (3): refreshRouteCache, cancelEdit, selectCategory(

### Community 20 - "simple-bootstrap.blade.php"
Cohesion: 0.50
Nodes (3): nextPage(, previousPage(, setPage(

### Community 21 - "simple-tailwind.blade.php"
Cohesion: 0.50
Nodes (3): nextPage(, previousPage(, setPage(

### Community 44 - "ip-users/⚡index.blade.php"
Cohesion: 0.40
Nodes (4): cancelEdit, selectUser({{ $u->id }}, , setTab(, startEdit({{ $ip->id }})

### Community 114 - "Website Design System & Theme Conventions"
Cohesion: 0.11
Nodes (18): 1. Design Identity & Core Aesthetic, 1. Skeuomorphic Cards & Containers, 2. Buttons & Tactile Controls, 2. Typography & Fonts, 3. Color Palette & Dark Mode System, 3. Modals & SweetAlert2 (SWAL) Integrations, 4. Component Design Patterns & Classes, 4. Inputs & Form Controls (+10 more)

### Community 115 - "TestCase"
Cohesion: 0.22
Nodes (3): Illuminate\Foundation\Testing\TestCase, TestCase, AntiDebuggerMiddlewareTest

### Community 117 - "⚡my-warn.blade.php"
Cohesion: 0.40
Nodes (4): acknowledge({{ $warn->id }}), acknowledge({{ $warnDetail->id }}), closeDetail, showDetail({{ $warn->id }})

### Community 118 - "warns/⚡index.blade.php"
Cohesion: 0.33
Nodes (4): closeCreateModal, closeDetail, selectUser({{ $u->id }}, , showDetail({{ $warn->id }})

## Knowledge Gaps
- **187 isolated node(s):** `$schema`, `name`, `type`, `description`, `laravel` (+182 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **34 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `Illuminate\Database\Eloquent\Model`?**
  _High betweenness centrality (0.011) - this node is a cross-community bridge._
- **Why does `scripts` connect `scripts` to `composer.json`?**
  _High betweenness centrality (0.009) - this node is a cross-community bridge._
- **Why does `BackendConfig` connect `Illuminate\Http\Request` to `User`, `Illuminate\Database\Eloquent\Model`?**
  _High betweenness centrality (0.008) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `User` (e.g. with `.handleCallback()` and `.run()`) actually correct?**
  _`User` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `$schema`, `name`, `type` to the rest of the system?**
  _187 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `composer.json` be split into smaller, more focused modules?**
  _Cohesion score 0.044444444444444446 - nodes in this community are weakly interconnected._
- **Should `Illuminate\Http\Request` be split into smaller, more focused modules?**
  _Cohesion score 0.10707070707070707 - nodes in this community are weakly interconnected._
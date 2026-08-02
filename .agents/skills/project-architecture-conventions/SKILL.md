---
name: project-architecture-conventions
description: Use when adding new features, creating new pages or dashboard views, refactoring routes or controllers, organizing Blade components and partials, managing frontend state, or performing maintenance tasks in this project to adhere to clean architecture, routing patterns, and maintainability standards.
---

# Project Architecture & Maintainability Conventions

This document outlines the architectural conventions, directory structure, routing rules, component organization, and maintenance workflows for the **Ryzumi API Frontend** project. Adhering to these guidelines ensures rapid feature updates and long-term project maintainability.

---

## 1. Directory Structure & Layer Responsibilities

The codebase follows a modular Laravel + Blade + Vite structure:

```
Ryzumi-API-Frontend/
├── app/
│   ├── Http/
│   │   ├── Controllers/      # Request handlers & view controllers
│   │   │   └── Api/          # Payment & internal API controllers
│   │   └── Middleware/       # Custom auth & role check middlewares
│   └── Models/               # Eloquent data models (User, etc.)
├── routes/
│   ├── web.php               # Page routes & dashboard endpoints
│   └── api.php               # Internal JSON API endpoints
├── resources/
│   ├── css/
│   │   └── app.css           # Centralized CSS design tokens & Tailwind v4
│   ├── js/                   # Frontend interactive logic & scripts
│   └── views/                # Blade template hierarchy
│       ├── layouts/          # Root layout templates (app, dashboard)
│       ├── pages/            # Public static pages (terms, privacy, docs, etc.)
│       ├── dashboards/       # Auth/Admin dashboard sub-features
│       ├── components/       # Reusable modular UI components
│       └── partials/         # Core layout inclusions (header, footer, etc.)
└── .agents/
    ├── rules/                # Project behavioral rules
    ├── workflows/            # Task workflows (e.g., graphify)
    └── skills/               # Agent skill knowledge base
```

---

## 2. Standard Workflow for Adding New Features

When adding a new page, feature, or dashboard section, follow these 5 steps:

### Step 1: Define Named Route in `routes/web.php`
- Always assign a descriptive name using dot notation (e.g., `dashboard.my-feature`).
- Enforce appropriate middleware groups (`guest`, `auth`) and role guards.

```php
// Standard User Dashboard Route
Route::middleware('auth')->group(function () {
    Route::get('/dashboard/my-feature', function () {
        return view('dashboards.my-feature.index');
    })->name('dashboard.my-feature');

    // Admin-Only Guarded Route (Role 1)
    Route::get('/dashboard/admin-feature', function () {
        if (auth()->user()->role != 1) {
            abort(403);
        }
        return view('dashboards.admin-feature.index');
    })->name('dashboard.admin-feature');
});
```

### Step 2: Create View File under `resources/views/`
- Place public pages under `resources/views/pages/`.
- Place authenticated dashboard views under `resources/views/dashboards/<feature_name>/index.blade.php`.
- Always extend the appropriate layout:
  - `@extends('layouts.app')` for public landing pages.
  - `@extends('layouts.dashboard')` for user/admin dashboard views.

```blade
@extends('layouts.dashboard')

@section('content')
    <div class="skeuo-card p-6">
        <h1 class="text-2xl font-bold mb-4">My Feature Title</h1>
        <!-- Feature Content -->
    </div>
@endsection
```

### Step 3: Modularize View Components
- Avoid monolith Blade files with more than 300 lines of code.
- Extract complex UI elements (tables, modals, forms, filter bars) into `resources/views/components/` or sub-partials.
- Reference theme design tokens (e.g. `.skeuo-card`, `.btn-primary`) as documented in the `website-design-theme` skill.

### Step 4: Handle Data & API Interactivity
- For AJAX requests or form submissions, route requests to dedicated Controllers under `app/Http/Controllers/Api/`.
- Return standardized JSON responses:
  ```json
  {
      "status": true,
      "message": "Operation successful",
      "data": {}
  }
  ```
- Display notifications using SweetAlert2 with project-standard skeuomorphic styling instead of raw `alert()`.

### Step 5: Enforce Internationalization (i18n) & Multilingual Standards
- All user-facing text strings in Blade views and components MUST be wrapped with the `__('...')` helper (e.g. `{{ __('Dashboard') }}`).
- Synchronize all new text keys across both `lang/en.json` and `lang/id.json`.
- Maintain the language switcher component `<x-language-switcher />` in layout headers.

### Step 6: Keep Knowledge Graph Updated
- After adding or modifying files, run `graphify update .` in terminal to refresh the codebase graph without API costs.

---

## 3. Maintenance & Refactoring Guidelines

1. **Route Name Consistency**:
   - Use dot notation: `pages.<name>` for public pages, `dashboard.<feature>.<action>` for dashboard features.
2. **Role & Permission Guarding**:
   - Consolidate admin checks (`auth()->user()->role == 1`) cleanly or use dedicated middleware to prevent permission leakage across dashboard endpoints.
3. **i18n & Multilingual Support**:
   - Never hardcode raw user-facing text without `__('...')`. Always update both `lang/en.json` (English default) and `lang/id.json` (Indonesian).
4. **Clean PHP Code & Import Standards**:
   - Always import classes at the top of PHP files (`use ...;`).
   - Avoid fully-qualified class names (FQCNs like `\Illuminate\Http\Request`) inside code body or PHPDoc comments when they can be imported.
5. **No Inline Styling Hacks**:
   - All theme overrides, 3D skeuomorphic gradients, and custom animations MUST be added to `resources/css/app.css` under documented utility classes.
6. **Vite & Asset Pipeline**:
   - Verify assets compile without errors after adding new styles or JS plugins using `npm run build` or running the Vite dev server `npm run dev`.
7. **Clean Code & Cleanup**:
   - Remove unused temporary routes, orphaned Blade partials, and test endpoints before pushing updates.

---

## 4. Maintenance Checklist for AI Agents

Before declaring a feature update complete:
- [ ] Route is named and placed in the correct middleware group in `routes/web.php`.
- [ ] View extends `layouts.app` or `layouts.dashboard` and is placed in proper directory.
- [ ] UI text strings are wrapped in `__('...')` and present in `lang/en.json` & `lang/id.json`.
- [ ] PHP imports are clean with simplified PHPDoc type hints (no unimported FQCNs).
- [ ] UI components follow the `website-design-theme` skeuomorphic & boxy design rules.
- [ ] Admin permissions (Role `1`) are checked for sensitive endpoints.
- [ ] Knowledge graph updated via `graphify update .`.

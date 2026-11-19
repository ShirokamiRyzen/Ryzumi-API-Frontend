---
name: website-design-theme
description: Use when creating, modifying, or refactoring UI components, Blade views, CSS styles, pages, forms, tables, popups, or layouts in this website to strictly maintain the Shadcn Modern UI & Anti-Slop Design System, semantic tokens, typography, hairline borders, and UI best practices.
---

# Website Design System & Theme Conventions (Shadcn Modern UI + Anti-Slop)

This document defines the core design identity, semantic CSS tokens, component primitives, typography, and anti-slop UI/UX standards for the **Ryzumi API Frontend** codebase.

---

## 1. Design Identity & Anti-Slop Principles

The website uses a **Shadcn Modern UI** design system built on strict **Anti-Slop Design** discipline:

1. **Semantic Zinc Neutral Palette**: Crisp light (`#ffffff` / `#f4f4f5`) and deep obsidian dark (`#09090b` / `#0c0c0f`) surfaces separated by 1px hairline borders (`border-border`).
2. **Shadcn Rose Primary + Semantic Accents**: Primary actions use Shadcn's Rose token (`--primary: #e11d48`, `text-primary-foreground: #ffffff`), paired with disciplined semantic icon/border accents (`rose`, `emerald`, `sky`, `amber`, `violet`) for KPI cards, feature grids, and status badges—without neon rainbow gradients or heavy glows.
3. **Zero Decorative Bloat (Anti-Slop)**:
   - NO blurred pastel blobs (`blur-[120px]`), NO low-poly triangle mesh overlays, NO floating tilted squares, NO bouncing/floating decorative animations (`animate-bounce`, `animate-ping` on static badges, `float-updown-*`).
   - NO skeuomorphic 3D inset bevels, NO `text-shadow` on buttons, NO cliché gradient text headlines (`bg-clip-text text-transparent`).
   - NO macOS red/yellow/green traffic-light dots on code blocks—use real HTTP method & status headers (`GET /api/... · 200 OK`).
4. **Consistent Radius & Elevation**:
   - Base radius token `--radius: 0.5rem` (`rounded-lg` for cards/dialogs, `rounded-md` for buttons/inputs/badges).
   - Elevation relies on crisp 1px borders (`border-border`) and whisper-subtle shadows (`shadow-xs` / `shadow-sm`).

---

## 2. Typography & Fonts

- **Primary Sans**: `Geist` (fallback: `Inter`, `ui-sans-serif`, `system-ui`)
- **Monospace**: `Geist Mono` (fallback: `JetBrains Mono`, `ui-monospace`)
  - Use `font-mono tabular-nums` for API stats, prices, IP addresses, quotas, timestamps, and HTTP endpoints.
- **Hierarchy**:
  - Headings use `font-semibold tracking-tight text-foreground` (avoid `font-black` or `font-cute`).
  - Secondary copy uses `text-muted-foreground`.

---

## 3. Semantic Color Tokens (`resources/css/app.css`)

All components MUST use semantic Tailwind v4 tokens mapped via `@theme inline`:

| Token Utility | Light Value | Dark Value | Usage |
| :--- | :--- | :--- | :--- |
| `bg-background` / `text-foreground` | `#ffffff` / `#09090b` | `#09090b` / `#fafafa` | Page canvas & primary text |
| `bg-card` / `text-card-foreground` | `#ffffff` / `#09090b` | `#0c0c0f` / `#fafafa` | Cards, panels, tables, dialogs |
| `bg-popover` / `text-popover-foreground` | `#ffffff` / `#09090b` | `#0c0c0f` / `#fafafa` | Dropdowns, tooltips, toasts |
| `bg-primary` / `text-primary-foreground` | `#18181b` / `#fafafa` | `#fafafa` / `#18181b` | Primary buttons & active highlights |
| `bg-secondary` / `bg-muted` | `#f4f4f5` | `#27272a` / `#18181b` | Subtle fills, icon wells, table headers |
| `text-muted-foreground` | `#71717a` | `#a1a1aa` | Descriptions, labels, metadata |
| `bg-accent` / `text-accent-foreground` | `#f4f4f5` / `#18181b` | `#27272a` / `#fafafa` | Hover & active nav states |
| `bg-destructive` / `text-destructive` | `#dc2626` | `#ef4444` | Errors, bans, delete actions |
| `border-border` / `border-input` | `#e4e4e7` | `#27272a` | All structural 1px borders & inputs |

---

## 4. Shadcn Component Primitives

Use semantic Tailwind classes or the predefined utility classes in `resources/css/app.css`:

- **Cards**: `rounded-lg border border-border bg-card text-card-foreground` (or `.ui-card`).
- **Primary Button**: `h-9 px-4 rounded-md bg-primary text-primary-foreground hover:opacity-90 text-sm font-medium` (or `.ui-btn-primary`).
- **Outline / Secondary Button**: `h-9 px-4 rounded-md border border-border bg-background hover:bg-accent text-foreground text-sm font-medium` (or `.ui-btn-outline`).
- **Inputs**: `.ui-input` (`h-10 rounded-md border border-input bg-background px-3 text-sm`).
- **Badges**: `px-2 py-0.5 rounded-md border border-border bg-muted text-muted-foreground text-[11px] font-medium` (or `.ui-badge`).
- **Tables**: Wrap `<table>` in `.overflow-x-auto` inside a bordered `bg-card rounded-lg overflow-hidden` container with `bg-muted/40` header rows and `divide-y divide-border` body rows.
- **Modals & SweetAlert2**: SweetAlert2 popups and toasts automatically inherit Shadcn tokens (`--card`, `--border`, `--primary`).

---

## 5. Best Practices Checklist for AI Agents

When building or modifying views:
- [ ] **Use Semantic Tokens**: Prefer `bg-background`, `bg-card`, `text-foreground`, `text-muted-foreground`, `border-border` over hardcoded `slate-*` or `pink-*` hex colors.
- [ ] **No Visual Slop**: Do NOT add gradient text, neon glows, blurred blobs, 3D skeuomorphic shadows, or gratuitous floating animations.
- [ ] **Tabular Monospace Data**: Apply `font-mono tabular-nums` to numeric counters, prices, rate limits, and IP addresses.
- [ ] **Dark Mode Compatibility**: Verify both light (`:root`) and dark (`html.dark`) appearances.
- [ ] **Table Responsiveness**: Always enclose tables in `.overflow-x-auto` with `min-width: 660px`.
- [ ] **Clean CSS**: Keep shared tokens and primitives in `resources/css/app.css` without `!important` brute-force overrides.

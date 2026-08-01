---
name: website-design-theme
description: Use when creating, modifying, or refactoring UI components, Blade views, CSS styles, pages, forms, tables, popups, or layouts in this website to strictly maintain the Skeuomorphic 3D & Glassmorphic theme, color system, typography, boxy rounded corners, animations, and UI best practices.
---

# Website Design System & Theme Conventions

This document defines the core design identity, theme tokens, component styling, animations, and UI/UX best practices for the **Ryzumi API Frontend** codebase. All new pages, components, and design updates MUST follow these guidelines to maintain visual consistency and a premium user experience.

---

## 1. Design Identity & Core Aesthetic

The website uses a hybrid **3D Skeuomorphic Tactile & Glassmorphic Design System**.

### Core Visual Principles
1. **Skeuomorphic 3D Elevation**: Buttons, cards, modals, and input elements feature physical depth, dual inset specular highlights, top/bottom bevel reflections, and subtle drop shadows.
2. **Sharp / Tegas Boxy Corners**: Card radiuses, buttons, inputs, modal containers, and badges are standardized to sharp boxy corners (`border-radius: 0.5rem !important` / 8px). Avoid large rounded pills (`rounded-3xl`, `rounded-full`) for main structural containers.
3. **Glassmorphic Depth**: Backdrop blur filters (`backdrop-filter: blur(12px)`) combined with gradient overlays.
4. **Vibrant & Playful Touches**: Signature Rose/Pink accent paired with smooth floating micro-animations.

---

## 2. Typography & Fonts

- **Primary Font**: `Plus Jakarta Sans`
  - Applied globally to body, headings (`h1`-`h6`), brand text, stats counters, and buttons.
- **Secondary / Accent Fonts**: `Fredoka`, `Outfit` (used in button typography base).
- **Global Theme Rule in CSS**:
  ```css
  @theme {
      --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
  }
  body, h1, h2, h3, h4, h5, h6, .brand-text, .stats-number, .btn-cute {
      font-family: 'Plus Jakarta Sans', sans-serif;
  }
  ```

---

## 3. Color Palette & Dark Mode System

### Primary Accent Colors (Signature Theme)
- **Primary Rose/Pink Gradient**:
  - Light: `linear-gradient(180deg, #fb7185 0%, #f43f5e 40%, #e11d48 75%, #be123c 100%)`
  - Tailwind Classes: `from-pink-500 to-rose-600`, `bg-pink-500`, `bg-pink-600`

### Background Gradients & Surfaces
- **Light Mode Surface**:
  - Gradient: `linear-gradient(180deg, #ffffff 0%, #f8fafc 50%, #f1f5f9 100%)`
  - Border: `rgba(203, 213, 225, 0.9)` (`border-slate-300`)
- **Dark Mode Surface**:
  - Dark variant class trigger: `html.dark` or `.dark`
  - Gradient: `linear-gradient(180deg, #1e2436 0%, #161a27 50%, #0f111a 100%)`
  - Border: `rgba(255, 255, 255, 0.12)`

### Semantic Status Colors
- **Success / Green**: `emerald-500` / `#10b981` (`linear-gradient(180deg, #34d399 0%, #10b981 40%, #059669 75%, #047857 100%)`)
- **Warning / Amber**: `amber-500` / `#f59e0b` (`linear-gradient(180deg, #fbbf24 0%, #f59e0b 40%, #d97706 75%, #b45309 100%)`)
- **Danger / Red**: `rose-500` / `red-500` (`linear-gradient(180deg, #f87171 0%, #ef4444 40%, #dc2626 75%, #991b1b 100%)`)
- **Info / Violet**: `violet-600` / `#8b5cf6` (`linear-gradient(180deg, #a78bfa 0%, #8b5cf6 40%, #7c3aed 75%, #6d28d9 100%)`)

---

## 4. Component Design Patterns & Classes

### 1. Skeuomorphic Cards & Containers
Always use predefined CSS classes for cards and panels:
- `.skeuo-card` & `.glass-card`: Interactive hoverable cards with subtle lighting updates on hover.
- `.glass-card-static` & `.skeuo-card-static`: Static background containers with zero hover movement.
- **Corner Standard**: `border-radius: 0.5rem !important` (8px).

### 2. Buttons & Tactile Controls
All buttons (`<button>`, `.btn`, `.btn-cute`, `input[type="submit"]`) inherit baseline 3D skeuomorphic styling:
- **Default 3D Elevation**:
  ```css
  box-shadow: inset 0 1px 0 0 rgba(255, 255, 255, 0.45),
              inset 0 -2.5px 0 0 rgba(0, 0, 0, 0.25),
              0 4px 8px -1px rgba(0, 0, 0, 0.18);
  ```
- **Hover State**: Increased top specular brightness, no disruptive Y-axis jump (`transform: none !important`).
- **Active Press State**: Physical tactile click-down feedback:
  ```css
  transform: translateY(1.5px) scale(0.985) !important;
  ```
- **Special Button Classes**:
  - `.btn-primary` / `.btn-skeuo-primary`: Signature pink/rose 3D button.
  - `.btn-secondary` / `.btn-skeuo-secondary`: Light slate / dark slate 3D button.
  - `.btn-icon` / `#themeToken` / `#sidebar-toggle`: Circular/Boxy tactile icon toggle buttons.
  - `.btn-pass-toggle`: Flat clean reset for password eye toggles inside input fields.

### 3. Modals & SweetAlert2 (SWAL) Integrations
- Swal alerts (`.swal2-popup`) must strictly inherit the 3D skeuomorphic theme:
  - Background: Matching surface gradient (light slate / dark navy).
  - Confirm Button: `.swal2-confirm` (Signature Pink 3D).
  - Cancel Button: `.swal2-cancel` (Dark Slate 3D).
- Custom Modals (`#tryModal`): Flex aligned, responsive bottom sheet on mobile, centered modal on desktop (`md:align-items-center`).

### 4. Inputs & Form Controls
- Text inputs (`input`, `select`, `textarea`) inherit `border-radius: 0.625rem !important`.
- Styled with clean border strokes, inset focus shadows, and dark mode adaptation.

### 5. Tables & Data Tables
- Always wrap `<table>` inside `.overflow-x-auto`.
- Minimum table width: `min-width: 660px` to guarantee zero mobile text squishing.
- Cell Padding: `0.875rem 1rem` (`py-3.5 px-4`) for roomy, comfortable scanning.
- Action Buttons in tables: Boxy icon buttons with `border-radius: 0.5rem`.

---

## 5. Micro-Animations & Dynamic FX

Integrate micro-animations to keep the interface engaging:

| Class / Keyframes | Purpose & Effect |
| :--- | :--- |
| `.kawaii-breathing` | Breathing scale & shadow glow effect for mascots |
| `.animate-float-slow` / `.animate-float-slower` | Gentle floating movement for decorative elements |
| `.float-updown-1` / `2` / `3` | Staggered vertical float for hero floating cards |
| `.animate-bubble-bounce` | Gentle bounce for speech bubbles |
| `.marquee-wrapper` & `.marquee-content` | Infinite horizontal scrolling marquee for tech stacks |
| `.page-transition` | Smooth page slide-up (`pageSlideUp` 0.4s cubic-bezier) |

---

## 6. Layout & Responsive Best Practices

1. **Mobile First Padding**: Ensure main scroll container `#main-content-scroll` has appropriate padding (`padding: 0.75rem` on mobile, scaled on desktop).
2. **Desktop Font Scaling**: Screen resolutions `1024px` & up auto-scale tiny arbitrary font classes (`text-[8px]` -> 10px, `text-[10px]` -> 12px) to preserve legibility.
3. **Custom Scrollbars**:
   - Sidebar (`#sidebar-nav`) and code blocks feature translucent pink/rose scrollbar thumbs (`rgba(236, 72, 153, 0.2)` -> hover `0.5`).
4. **JSON Syntax Highlighting**:
   - String: `#a5d6ff`, Number: `#d2a8ff`, Boolean: `#ff7b72`, Null: `#79c0ff`, Key: `#7ee787`.

---

## 7. Blade Component & Asset Guidelines

- **Style Entry Point**: `resources/css/app.css` (Tailwind v4 `@import 'tailwindcss'`).
- **Layout Architecture**:
  - `resources/views/layouts/app.blade.php`: Main public layout.
  - `resources/views/layouts/dashboard.blade.php`: User dashboard layout.
- **Partials & Components**:
  - Headers, Footers, Greetings, Theme Initializer located in `resources/views/partials/`.
  - Reusable component blocks located in `resources/views/components/`.

---

## 8. Best Practices Checklist for AI Agents

When building or modifying views:
- [ ] **Check Corner Radii**: Do NOT introduce arbitrary large pill radiuses (`rounded-3xl` or `rounded-full`) for main card panels or container boxes. Keep them boxy (`0.5rem` / 8px).
- [ ] **Check Button Classes**: Ensure buttons use `.btn`, `.btn-cute`, or `.btn-primary` so skeuomorphic 3D elevation and active press states apply.
- [ ] **Dark Mode Compatibility**: Test both light and dark mode classes (`dark:...` and `html.dark`).
- [ ] **Table Responsiveness**: Always enclose tables in `.overflow-x-auto` with `min-width: 660px`.
- [ ] **Alert Styling**: Use SweetAlert2 with project-standard skeuomorphic classes or custom Blade modals.
- [ ] **Keep CSS Consolidated**: Prefer using existing utility classes in `resources/css/app.css` instead of introducing raw inline styles or conflicting Tailwind overrides.

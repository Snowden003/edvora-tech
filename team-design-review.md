## resources/views/team/index.blade.php

resources/views/team/index.blade.php:15 - `transition: all` → list properties explicitly (animated: background, border, box-shadow, transform)
resources/views/team/index.blade.php:53-58 - prefers-reduced-motion present ✓

### Accessibility
- Icon-only social buttons (LinkedIn, GitHub, Telegram, Email icons) lack `aria-label` - should add `aria-label` attribute or use `title` appropriately
- Avatar images have `alt` attribute with member name ✓
- Focus-visible styles missing on interactive elements (team cards, buttons, links)
- No `outline-none` without focus replacement found (good)

### Focus States
- No visible `focus-visible` rings or outlines on focusable elements
- Team card hover effects exist but no corresponding focus-visible states
- Violates: "Interactive elements need visible focus: `focus-visible:ring-*` or equivalent"

### Animation
- `transition: all 0.35s cubic-bezier(0.2, 0.8, 0.2, 1)` on team-card → must be split into specific properties
- Avatar `transform` transition is acceptable (transform-only is compositor-friendly)
- `prefers-reduced-motion` media query present ✓

### Images
- Avatar images have explicit width/height (90x90) ✓
- onerror fallback fallback to ui-avatars.com ✓
- Below-fold images not applicable (avatars are above-fold)

### Typography
- Proper use of `&nbsp;` and `…` not found issues
- Curly quotes not applicable

### Navigation & State
- Filter button functionality works via data attributes
- Search functionality present
- No deep-link state found in query params (minor)

### Touch & Interaction
- No `touch-action: manipulation` set
- No `-webkit-tap-highlight-color` set
- No `overscroll-behavior: contain` on modals/drawers (no modals on this page)

### Safe Areas & Layout
- No full-bleed layouts needing `env(safe-area-inset-*)`
- No unwanted scrollbars detected

### Dark Mode & Theming
- `color-scheme: dark` NOT found in layouts.app → add to `<html>` tag
- `<meta name="theme-color">` not checked

### Anti-patterns flagged
- `transition: all` → must replace with explicit property transitions
- Missing focus-visible styles on interactive elements
- Missing `color-scheme: dark` on html element
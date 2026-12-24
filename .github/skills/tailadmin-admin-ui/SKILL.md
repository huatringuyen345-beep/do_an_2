---
name: tailadmin-admin-ui
description: Use TailAdmin-inspired layout and interaction patterns when improving the Tài Nguyên PHP management dashboard, navigation, forms, metrics, or data tables.
---

# TailAdmin-inspired management UI

Use the TailAdmin free dashboard as a design reference for the staff area, not as a framework migration.

## Source and project constraints

- Reference: https://github.com/TailAdmin/tailadmin-free-tailwind-dashboard-template
- The referenced free template is MIT licensed. Do not copy its complete templates, assets, or bundled dependencies into this project unless explicitly requested; create original adaptations and retain notices if source code is reused.
- The management application is PHP with shared CSS and small vanilla JavaScript enhancements. Keep that stack; do not add Tailwind, Alpine, Webpack, React, or npm dependencies for ordinary visual changes.
- Shared layout lives in `Website_Manage/includes/header.php` and `footer.php`; shared styles live in `Website_Manage/assets/css/admin.css`. Keep role-based navigation and all server-side permission checks unchanged.

## Visual direction

- Use a compact, responsive sidebar, clear page title/user area, and a light content canvas with deep navy navigation.
- Use a restrained set of blue, indigo, teal, amber, and rose accents for metrics and status; keep body text and table data high contrast.
- Prefer distinct metric cards, consistent section headers, quiet borders, and small elevation over excessive gradients or decoration.
- Use inline SVG line icons with `aria-hidden="true"`; avoid emoji and icon-only controls without accessible names.

## Dense data and interactions

- Keep long tables within a bounded scroll region; use a sticky header, visible custom scrollbar, and horizontal scrolling when required.
- Make overflowing table regions keyboard-focusable and label them from their section heading. Preserve full table data and provide a non-clipped print layout.
- Use native buttons/links, visible `:focus-visible` styles, and touch targets around 44px. Do not reveal essential controls only on hover.
- Honor `prefers-reduced-motion`, use responsive breakpoints, and preserve existing form, navigation, and permission behavior.

## Before delivering

- Test the shared layout at desktop and mobile widths.
- Verify collapsed/expanded navigation with keyboard as well as pointer.
- Verify a long table scrolls vertically and horizontally as needed, its heading remains visible, and the region has an accessible name.
- Run PHP lint for changed PHP files and inspect the rendered UI in a browser when available.

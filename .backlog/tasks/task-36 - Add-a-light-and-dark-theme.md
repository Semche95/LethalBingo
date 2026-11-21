---
id: TASK-36
title: Add a light and dark theme
status: Done
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-21T17:19:00Z'
labels:
  - ui
dependencies: []
priority: low
type: feature
ordinal: 40000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The interface has only one theme. Allow switching between a light theme and a dark theme, relying on what Bootstrap 5.3 and Tabler already provide.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 A switcher allows going from the light theme to the dark theme
- [x] #2 The choice is kept from one visit to the next
- [x] #3 All pages remain readable in both themes
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [x] #1 Every new class in `src/Service/`, `src/Controller/` or `src/Repository/` comes with its test
- [x] #2 Every entity change comes with its migration and updated fixtures
- [x] #3 The docs affected by the change (`docs/`, `AGENTS.md`, `.claude/`) are updated
- [x] #4 `just test` passes
- [x] #5 `just sf lint:container` passes
- [x] #6 `just phpstan` passes
- [x] #7 `just cs` passes
- [x] #8 `just rector` passes
<!-- DOD:END -->

## Implementation Plan

<!-- SECTION:PLAN:BEGIN -->
Revised design (user decisions and review integrated, to be validated before any code)

1. Current state
- `<html data-bs-theme="dark">` hard-coded in `layouts/base.html.twig`. Bootstrap 5.3 and Tabler already provide their light (`:root`) and dark (`[data-bs-theme="dark"]`) variables: it is enough to drive this attribute.
- `base.css` already has a dark override (`--bingo-border-color`, `--app-hover-bg`, `--app-header-bg`), `toasts.css` and `tom-select.css` already have both variants.
- Game page (`body.game-page`): dark-only palette in `game/theme.css` (41 variables that rewire the `--tblr-*`), described in `docs/GAME.md`.
- CSP `script-src 'self'` without nonce and "no inline JS in Twig". The Vite scripts are modules, hence deferred: too late to avoid the flash.

2. Flash-free mechanism: blocking external script in `<head>`
- `public/theme-init.js`, classic JS (neither module nor `defer`), loaded by `<script src="/theme-init.js">` at the top of `base.html.twig`, before the stylesheets. Allowed by `'self'`, run before the first render: no flash, even on the first load and in system mode.
- Fallback without JS: `data-bs-theme="dark"` stays hard-coded on `<html>` in `base.html.twig`; the script replaces it right away.
- Cache: `/theme-init.js` has no hash in its name. The Caddyfile sends it `Cache-Control: no-cache` (ETag revalidation on every full load, 304 response with no content), so that a change to the file is picked up right away.
- Outside Vite on purpose: Vite only produces deferred modules. Tiny file, cached by the browser; a single blocking request per full load, none on Turbo visits (the `<head>` is kept, and so is the attribute of `<html>`).
- Alternatives rejected: cookie and server rendering (the server does not know the system preference, a script would still be needed for the auto mode, hence two mechanisms); CSS `@media (prefers-color-scheme)` (Tabler only wires its dark variables to `[data-bs-theme="dark"]`, its whole dark set would have to be copied); `Sec-CH-Prefers-Color-Scheme` Client Hint header (Chromium only, absent from the first request without an extra round trip).

3. Persistence: localStorage
- `theme` key, values `light` or `dark`; no key = system mode. Read synchronously by the blocking script, so no cookie needed (the server does not have to know the theme).
- Invalid value or inaccessible localStorage (strict private browsing): system mode, no error.

4. Contracts (no globals)
- `public/theme-init.js` is the only source of the logic (key, resolution, application):
- `assets/controllers/theme_switcher_controller.ts`: `choose` action with a `preference` parameter (`data-theme-switcher-preference-param`), which emits `document.dispatchEvent(new CustomEvent('app:theme', {detail: preference}))`. It knows neither the key nor the storage. Nothing to declare in `env.d.ts`.
- The icon and the checkmark of the active choice follow `data-theme-preference` in CSS: correct from the first render, without JS.

5. Switcher (same component everywhere)
- `templates/components/ThemeSwitcher.html.twig`, anonymous Twig component, `buttonClass` prop. Icon button (`tabler:sun`, `tabler:moon` or `tabler:device-desktop` depending on the preference, `aria-label`/`title` "Theme") that opens a `dropdown-menu-end` Bootstrap dropdown: "Light", "Dark", "System", checkmark on the active choice (`aria-checked`).
- Navigation bar (`layouts/main.html.twig`): in `navbar-nav order-md-last`, before the profile, logged in or not, `buttonClass: 'nav-link btn btn-link'`. Covers home, login, profile and referee area.
- Game page (`game/game.html.twig`): in the fixed bar at the top right, next to the Home button, for the referee and the players, `buttonClass: 'btn btn-icon btn-overlay'`. Display setting local to the browser, no server request: compatible with "read-only players".
- Error pages: nothing to add, they extend `base.html.twig` and thus follow the theme, with no switcher.
- `assets/styles/components/theme-switcher.css` (icon and checkmark depending on `data-theme-preference`), imported in `app.css`.

6. App colors (outside the game page): exhaustive inventory
New `--app-*` variables in `base.css`, light value under `:root`, dark under `[data-bs-theme="dark"]`, then replacement in the rules:
- `base.css:14-20`: `--app-blue`, `--app-green`, `--app-yellow` (and their `-rgb`, gradients) have only one value; add their light variant (yellow `#fcc419` unreadable on light, plan a dark `--app-yellow-text` for text).
- `base.css:140`: `#ff5400`.
- `bingo/board.css:34`: `#5d9010`; `bingo/board.css:56-57`: `rgba(204, 41, 41, 0.14)` and `rgba(204, 41, 41, 0.30)` (to be wired to `--app-danger-rgb`).
- `components/teams.css:34`: `.btn-ghost-danger` with `#fff` text on transparent background, invisible on light; `components/teams.css:62`: `rgba(134, 142, 150, 0.15)`; `components/teams.css:77`: `rgba(210, 153, 34, 0.15)`.
- `pages/dashboard.css:179`: `rgba(134, 142, 150, 0.2)`; `:203`: `rgba(255, 193, 68, 0.08)`; `:212`: `rgba(255, 145, 0, 0.08)`; `:229-234`: pastel `--season-border`, to be checked on a light background (stronger variant on light if needed); `:236-241` season badges (pastel background, dark text) readable in both themes, kept.
- `pages/games-grid.css:56-57, 79, 84, 94, 127-128, 133-134, 138-139`: backgrounds, texts and borders designed for dark; `:114` fallback `#206bc4` of `--tblr-primary`, kept.
- `pages/home.css:172`: gradient `#475569` to `#334155`.
- Team colors (`TeamColorExtension`, 10 medium hues) set in `style=` (border of `TeamList`, `--team-color` of `games-grid.css:70`): contrast to be checked on a light background; never used as a background under `#fff` text.
- Images: navbar logo, home GIF and error page GIFs to be checked on a light background.
Values deliberately identical in both themes (kept hard-coded): `#fff` on a solid colored background (`base.css:66`, `components/surface-cards.css:41`, `pages/dashboard.css:188, 193`, `pages/home.css:52, 95, 173`, `pages/auth.css:7`), `rgba(0, 0, 0, x)` shadows (`base.css:91, 96`, `components/surface-cards.css:20`, `pages/home.css:43, 83`), `rgba(var(--…-rgb), x)` (already themable), gradient `pages/dashboard.css:46`, season badges `pages/dashboard.css:236-241`, toasts (`components/toasts.css`, already in two variants).
End-of-task check, which must come back empty once these lines are excluded:
`grep -rnE '#[0-9a-fA-F]{3,8}\b|rgba?\([0-9]' assets/styles | grep -vE ':\s*--' | grep -vE 'game/palette.css|components/toasts.css'` then removal of the lines listed above as deliberate.

7. Light palette of the game page
- New `game/palette.css` file (imported before `game/theme.css`): light variables under `.game-page`, current dark values moved under `[data-bs-theme="dark"] .game-page`. `game/theme.css` keeps the Tabler rewiring and the rules (it would exceed 300 lines with both palettes).
- Identity kept: HUD orange `#f8400c` as main color (dark `--app-on-primary` unchanged), 3270 font, orange corners and glow, same role split (green validation, blue information, yellow highlights, crimson reset). Warm "terminal paper" background rather than pure white.
- Proposed light values (AA contrast to be checked visually): `--app-bg #f3efe9`, `--app-surface #fbf8f4`, `--app-surface-2 #ebe5de`, `--app-surface-3 #ddd5cc`, `--app-border #d6cdc3`, `--app-text #1d1918`, `--app-text-muted #5f5550`, `--app-shade rgb(0 0 0 / 0.08)`, `--app-hover-bg rgb(0 0 0 / 0.05)`, `--app-overlay-shadow rgb(0 0 0 / 0.18)`, `--app-primary-text #c2320a`, `--app-green #3f9a22`, `--app-green-text #2a6f15`, `--app-blue-text #2a44d6`, `--app-yellow #e0a800`, `--app-danger-text #a4133c`, `--bingo-square-validated-bg #d6efcb`, hidden grids with stripes `rgb(0 0 0 / 0.05)` on `#e6e0d8` (validated: green stripes on `#e3f2dc`), background radial halo at reduced opacity.
- AA contrast rules on light: `--app-primary-text` and `--app-yellow-text` only as text on `--app-bg` and `--app-surface` (never on `--app-surface-3`); `--app-green` (`#3f9a22`) never as text, only as background, border or badge; green buttons: `#fff` on `#3f9a22` gives 3.59, insufficient, so dark text (`--app-on-primary`) or a darker green background, to be settled at the visual check.
- New `--app-yellow-text` variable (`#ffc21a` on dark, `#8a6500` on light) for yellow texts (`btn-outline-warning` button, pause), the bright yellow being unreadable on a light background.

8. Tests (Vitest, no PHP class added)
- `assets/tests/theme_init.test.ts` (loads `public/theme-init.js` in jsdom, `matchMedia` and localStorage mocked): no key = system theme; stored `light`/`dark`; invalid stored key = system; `app:theme` event (`light`, `dark`, `auto` which removes the key, invalid value ignored); `storage` event from another tab applied; system change applied in auto mode, ignored in explicit mode; `setPreference('auto')` removes the key; localStorage that throws an error = system without crashing.
- `assets/tests/theme_switcher_controller.test.ts`: `choose` emits `app:theme` with the right preference.

9. Docs
- `docs/GAME.md`: two-theme palette, `game/palette.css`, `--app-yellow-text`, theme switcher on the page.
- `.claude/rules/ui-ux.md`: every color has its light and dark value; line 14, the reference to `game/theme.css` for the palette becomes `game/palette.css`.
- `.claude/rules/frontend.md`: `public/theme-init.js` exception: classic JS file (neither TypeScript nor module, outside Vite), loaded as blocking to avoid the flash, served with `Cache-Control: no-cache` and import order of `game/palette.css`.

10. Visual check (https://lethalbingo.localhost), each page in light, in dark and in system mode (system light then dark via `prefers-color-scheme` emulation)
- Each time: full reload without flash, choice kept after closing the tab, Turbo navigation without going back to the old theme, correct icon and checkmark.
- Public: home, login, errors 403, 404, 500.
- Referee: profile, dashboard and its tabs, games grid, modals (Tom Select), toasts of the four types.
- Game `/game/{slug}` on the referee side (notes, history, timer tools, reset and its confirmation) and on the player side (hidden grid, validated squares, mobile); switcher in the fixed bar on both.
- Two tabs open: a change in one applies to the other.
- Without JS: dark fallback theme.
- Team colors, logo, home and error GIFs on a light background.
- System theme change while the page is open in system mode: immediate switch.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Design written in the plan, implementation waiting for user decisions:
1. Default theme without a cookie: dark as today, or system preference (Auto choice in addition, possible flash on the first visit outside Chromium)?
2. Does the game page (Lethal Company atmosphere) always stay dark, or is a light palette needed for game/theme.css?
3. If it follows the theme, should the switcher be added to it (no navigation bar), for the referee only or also for the players?
4. Do the error pages follow the choice (without a switcher) or stay dark?

User decisions:
- default theme with no saved choice: system preference;
- the game page also follows the theme (light palette to create for game/theme.css), with the switcher for the referee as well as for the players;
- the error pages follow the chosen theme, without a switcher.

Implemented according to the revised plan (no commit). Deviations and findings: Tabler's --tblr-muted-fg equals --tblr-light in both themes (almost white text), replaced by --app-text-muted (13 rules); .btn-ghost-danger had #fff text; .bingo .bingo-square had a --tblr-white text; --bingo-square-blue and the hover of the main button of the game page (--app-primary-hover) received a light variant. End-of-task grep empty (only game/palette.css and components/toasts.css, already in two variants, are excluded). Visual check in both themes and in system mode remains.

Verified on screen: home, login, dashboard, games grid, bingo sheet, referee and player game page (mobile 375 px), 404 error in light and dark; system mode (follows prefers-color-scheme and switches live), Light/Dark/System menu with checkmark, choice kept after reload and Turbo navigation, switcher present on the player side. Independent verifier: compliant; two dark hues fixed to stay identical to before.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
Light, dark or system (default) theme, chosen with a switcher in the navigation bar and on the game page (referee and players), remembered in the browser and applied before display by public/theme-init.js; light palette of the game page; dark theme unchanged.
<!-- SECTION:FINAL_SUMMARY:END -->

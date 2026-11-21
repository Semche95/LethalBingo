---
paths:
  - "assets/**"
  - "vite.config.ts"
  - "vitest.config.ts"
  - "package.json"
---

# Frontend

- Vite, Bootstrap 5.3 + Tabler, Turbo + Stimulus, Symfony UX Live Components.
- No `console.log`, no inline JS in Twig, systematic `removeEventListener` with the same bound reference (`connect()` / `disconnect()`).
- Styles: `assets/app.css` only contains `@import`s, in cascade order; the rules go in `assets/styles/`, one file per topic (`components/`, `pages/`, `bingo/`, `game/`), under 300 lines each. `game/mobile.css` stays imported last, `game/palette.css` right before `game/theme.css`.
- Exception: `public/theme-init.js` is a classic JS file (neither TypeScript nor a module, outside Vite), loaded without `defer` in the `<head>` to set the theme before the first render; served with `Cache-Control: no-cache` (`frankenphp/Caddyfile`). The only one to know the localStorage key `theme`: the selector sends it the choice through the `app:theme` event.

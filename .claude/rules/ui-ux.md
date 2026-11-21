---
paths:
  - "templates/**"
  - "assets/**"
---

# UI/UX: buttons and destructive actions

- Solid button reserved for actions that must stand out (main action, destructive action); secondary actions in outline/ghost. No strict limit per screen: it is a matter of visual hierarchy, not a count.
- Irreversible deletion: isolated zone (a "danger zone" type) + mandatory confirmation (modal or double confirmation).
- Minor deletion icons: grey by default, red only on hover/focus.
- Deletion impossible (business rule, dependencies…): button displayed but disabled, with a tooltip explaining why (never hidden, nor clickable only to end on an error).
- Red reserved for real points of no return, as few as possible per screen. Rely on the existing `solid` / `outline` variants.
- Colors: reuse the `--app-*` and `--bingo-*` variables of `assets/styles/base.css` (game page palette: `assets/styles/game/palette.css`) (or Tabler's `--tblr-*`), never a hard-coded color.
- Light and dark themes: every color has its light value (`:root` or bare selector) and dark value (`[data-bs-theme="dark"]`), with AA contrast (4.5:1) for text in both themes.

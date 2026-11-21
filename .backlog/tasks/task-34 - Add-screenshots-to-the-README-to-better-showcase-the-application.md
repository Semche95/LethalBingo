---
id: TASK-34
title: Add screenshots to the README to better showcase the application
status: To Do
assignee: []
created_date: 2026-10-02 23:06
updated_date: '2026-11-21T17:19:00Z'
labels:
  - contenu
dependencies:
  - TASK-35
  - TASK-39
priority: low
type: docs
ordinal: 38000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The README currently only shows the home page and the referee dashboard, with demo data in fake Latin text. The screens that show the point of the project do not appear in it: the bingo grid on the player side and the referee dashboard during a game. Visitors of the repository cannot easily run the application, so the screenshots are their main preview.

**Clarifications**
- The implementer prepares the README; the orchestrator takes the screenshots with Playwright on https://lethalbingo.localhost and places them in `assets/img/screenshots/`.
- Data: the demo set of TASK-39, in English, interface in English.
- The two current screenshots (home, dashboard) are redone with this data, and two new ones are added: grid on the player side and referee dashboard during a game in progress.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 The README shows the bingo grid on the player side during a game
- [ ] #2 The README shows the referee dashboard during a game in progress
- [ ] #3 The screenshots display credible data, without fake Latin text
- [ ] #4 The home and dashboard screenshots are redone with the English demo set
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [ ] #1 Every new class in `src/Service/`, `src/Controller/` or `src/Repository/` comes with its test
- [ ] #2 Every entity change comes with its migration and updated fixtures
- [ ] #3 The docs affected by the change (`docs/`, `AGENTS.md`, `.claude/`) are updated
- [ ] #4 `just test` passes
- [ ] #5 `just sf lint:container` passes
- [ ] #6 `just phpstan` passes
- [ ] #7 `just cs` passes
- [ ] #8 `just rector` passes
<!-- DOD:END -->

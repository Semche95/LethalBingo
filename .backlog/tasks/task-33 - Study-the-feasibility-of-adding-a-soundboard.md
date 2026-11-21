---
id: TASK-33
title: Study the feasibility of adding a soundboard
status: To Do
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - contenu
dependencies: []
priority: medium
type: spike
ordinal: 37000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The application already plays sounds for the timer. A soundboard would allow triggering other sounds during a game to liven it up. Before developing it, its feasibility must be studied: who triggers the sounds, who hears them, and how to broadcast them live to the players.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 The expected uses are described (who triggers the sounds, who hears them)
- [ ] #2 The possible technical solutions are compared
- [ ] #3 A recommendation is recorded in Backlog.md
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

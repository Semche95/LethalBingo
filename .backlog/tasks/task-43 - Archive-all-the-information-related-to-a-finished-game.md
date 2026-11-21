---
id: TASK-43
title: Archive all the information related to a finished game
status: To Do
assignee: []
created_date: '2026-11-05T19:56:00Z'
updated_date: '2026-11-21T17:19:00Z'
labels:
  - historique
  - gestion-parties
dependencies: []
priority: low
type: feature
ordinal: 47000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
A finished game currently remains directly linked to the other tables (team, round, bingo, squares, rules): any modification or deletion of one of this data changes or breaks the history of the game. At the end of a game, all the information linked to it must be archived with it, and the finished game must no longer be directly linked to the other tables.

**See also**
- TASK-20: Allow entering the rules in the dashboard
- TASK-29: Forbid editing a round or a team if an associated game is in progress or finished
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 At the end of a game, all the information linked to it is archived with it
- [ ] #2 A finished game is no longer directly linked to the other tables
- [ ] #3 Modifying or deleting an original piece of data does not change a finished game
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

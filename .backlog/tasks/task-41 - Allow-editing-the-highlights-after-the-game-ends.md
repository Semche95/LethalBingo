---
id: TASK-41
title: Allow editing the highlights after the game ends
status: To Do
assignee: []
created_date: '2026-11-04T16:45:00Z'
updated_date: '2026-11-21T17:19:00Z'
labels:
  - historique
dependencies: []
priority: low
type: feature
ordinal: 45000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Once the game is finished, the highlights list stays viewable but is no longer editable: the referee can no longer complete a note, correct it or delete a highlight, although the final video is edited after the game. It remains to decide whether this after-the-fact editing is useful, then to allow it if so.

**See also**
- TASK-17: Allow marking a highlight during the game

**Clarifications**
- Decision: only the note of a highlight remains editable after the game ends. Deleting a highlight remains forbidden after the end.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 The decision to allow or not editing the highlights after the game ends is made
- [ ] #2 After the game ends, the referee can edit the note of a highlight
- [ ] #3 After the game ends, deleting a highlight remains impossible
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

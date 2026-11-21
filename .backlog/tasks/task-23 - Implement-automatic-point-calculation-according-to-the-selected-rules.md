---
id: TASK-23
title: Implement automatic point calculation according to the selected rules
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - regles-scoring
dependencies:
  - TASK-21
documentation:
  - .backlog/docs/doc-1 - Scoring-rules-scale.md
priority: medium
type: feature
ordinal: 27000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The score of a game is currently computed by hand. The application must automatically compute the points of a game from the rules selected for it. The scale is set in the "Scoring rules scale" document.

**See also**
- TASK-21: Allow choosing the rules specific to each game
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The scale of each scoring rule is set
- [x] #2 The points of a game are computed automatically from the rules selected for it
- [x] #3 The breakdown of the points obtained per rule is displayed to the referee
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

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Scale: points = value × coefficient (doc-1). Values of the free rules in `GameRuleValue` (one per game and rule). Once the game is finished, a Points button next to the highlights opens the `game-points-modal` modal (`GamePoints` Live Component), where the referee enters the free rules. Computed in `GameScoreService::compute()`, recalculated on every display. Rules of a round sorted by identifier (`OrderBy`), like in the Rules tab. Resetting and removing a rule from the round delete the values concerned. Verified on screen at 1280 and 375 px.
<!-- SECTION:NOTES:END -->

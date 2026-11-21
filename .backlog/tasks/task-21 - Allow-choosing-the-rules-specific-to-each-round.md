---
id: TASK-21
title: Allow choosing the rules specific to each round
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - regles-scoring
dependencies:
  - TASK-20
documentation:
  - .backlog/docs/doc-1 - Scoring-rules-scale.md
priority: medium
type: feature
ordinal: 25000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Not all rounds are played with the same rules. When creating or editing a round, the referee must be able to choose, among the rules entered in the dashboard, the ones that apply to this round.

**See also**
- TASK-20: Allow entering the rules in the dashboard
- TASK-22: Add a rules reminder on the game page
- TASK-23: Implement automatic point calculation according to the selected rules
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The round form offers the rules entered in the dashboard
- [x] #2 The referee can select several rules for a round
- [x] #3 The selected rules are saved with the round and found again when editing it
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
1. GameRound → Rule many-to-many relation, migration and fixtures
2. Checkbox field in the bingo form, synchronized by BingoService
3. Deleting a rule: removed from the rounds (ON DELETE CASCADE)
4. Tests, README, visual check
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Unidirectional `GameRound::$rules` relation (`game_round_rule` table, `ON DELETE CASCADE` on the rule side: a deleted rule leaves the rounds, user's choice; the delete modal says so).
`BingoDto::$rules`, `rules` field (multiple EntityType, checkboxes, `findAllOrdered()` order, optional) in `BingoFormType`.
`BingoService::entityToFormDto()` adds the rules to the DTO for the form only (no extra query on the game pages); `create`/`update` synchronize the selection.
Fixtures: each round applies the computed rules and one more free rule than the previous one.
Verified on https://lethalbingo.localhost: selection changed, saved and found again.

Rules displayed as Tabler pills (`form-selectgroup-pills`) with their coefficient; coefficient format shared with the Rules tab by the `coefficient` macro.
<!-- SECTION:NOTES:END -->

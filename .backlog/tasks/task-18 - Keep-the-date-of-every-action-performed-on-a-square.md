---
id: TASK-18
title: Keep the date of every action performed on a square
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - historique
dependencies: []
priority: medium
type: feature
ordinal: 22000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Today, only the date on which a square is revealed or validated is kept, and it disappears when the square is hidden or invalidated. The application must keep a dated trace of every action performed on a square during a game, including when the same action is repeated, so that the full course of the game can be reconstructed.

**See also**
- TASK-19: Display the action history to the right of the bingo with the highlights
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The reveal date is kept
- [x] #2 The hide date is kept
- [x] #3 The validation date is kept
- [x] #4 The invalidation date is kept
- [x] #5 A repeated action on the same square keeps the date of each occurrence
- [x] #6 Two simultaneous actions on the same game (double click, two referees) are applied one after the other and never record the same action twice
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [x] #1 Every new class in `src/Service/`, `src/Controller/` or `src/Repository/` comes with its test
- [x] #2 Every entity change comes with its migration and updated fixtures
- [x] #3 `just test` passes
- [x] #4 `just sf lint:container` passes
- [x] #5 `just phpstan` passes
- [x] #6 `just cs` passes
- [x] #7 `just rector` passes
<!-- DOD:END -->

## Implementation Plan

<!-- SECTION:PLAN:BEGIN -->
1. New `GameSquareAction` entity (game, square, type, date) and `SquareActionType` enum.
2. Record an action on every effective reveal, hide, validation and invalidation in `BingoService`.
3. Clear the history along with the marks when a game is reset.
4. Migration, fixtures, tests.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
`game_square_action` log next to the existing marks (`BingoSquareRevealed`/`BingoSquareValidated`), which keep the current state of the grid. `BingoService::mark()`/`unmark()` persist the action in the same flush as the mark: a concurrent reveal rejected by the uniqueness constraint records nothing, and neither does hiding or invalidating an unmarked square.
`ON DELETE CASCADE` foreign keys to the game and the square; `Game::getSquareActions()` sorted by date then id (dates are to the second, the id breaks ties). `GameService::reset()` also deletes the history.
No dedicated repository: no specific query for now, to be added with the history display.
Fixtures: started games get revealed and validated squares with their history, including repeated actions (revealed, hidden, revealed again).
Tests: `BingoServiceTest` (action recorded per type), `GameServiceTest` (reset), `BingoServiceSquareActionsTest` against the database (repeated action, no action on an unmarked square).

Concurrency: `symfony/lock` installed. Every action on the squares of a game (state check, modification, saving) runs under a per-game lock (`game-squares-<id>`), a PostgreSQL advisory lock taken on the Doctrine connection (`DoctrineDbalPostgreSqlStore` declared in `services.yaml`, `framework.lock: false` because the framework config only builds this store from a DSN, which would duplicate `DATABASE_URL`). The uniqueness constraint remains as a safety net. Blocking between two processes checked by hand on the dev database.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
Every reveal, hide, validation and invalidation of a square is now kept with its date in a per-game history, including repeated actions; it is cleared when the game is reset.
<!-- SECTION:FINAL_SUMMARY:END -->

---
id: TASK-31
title: Allow displaying the visible squares of the bingo before the game starts
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - preparation
dependencies: []
priority: medium
type: feature
ordinal: 35000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Before a game starts, players do not see the content of any square, even those meant to be visible from the start. The visible squares of the bingo must be displayed to the players before the start, so that they can prepare their game. Hidden squares stay masked until they are revealed.

**See also**
- TASK-44: Cut off the access of a player who already has the page open when the game link is regenerated
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Before the start, players see the content of the visible squares
- [x] #2 Before the start, the content of the hidden squares is not sent to the players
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
Already implemented by commit da207c9: BingoService::gameSquares() sets to null the label and category of the squares that are neither visible nor revealed, before as well as during the game; covered by GameControllerTest::testPlayerReceivesOnlyVisibleAndRevealedLabelsBeforeTheStart.
Verified: logged-out player page of a not started game (visible squares displayed, hidden squares as ??? and absent from the HTML); security-auditor audit with no leak (HTML, Live props and actions, Mercure, public routes, reset).
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
Behavior already in place since da207c9, verified by test, on screen and by a security audit; no code change.
<!-- SECTION:FINAL_SUMMARY:END -->

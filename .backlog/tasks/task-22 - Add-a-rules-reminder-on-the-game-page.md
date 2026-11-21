---
id: TASK-22
title: Add a rules reminder on the game page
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
ordinal: 26000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Players do not have the rules in front of them during the game. The game page must remind the rules chosen for this game, so that players can consult them at any time without leaving the page.

**See also**
- TASK-21: Allow choosing the rules specific to each game
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The game page displays the rules selected for this game
- [x] #2 The reminder is visible to the players as well as to the referee
- [x] #3 A game with no selected rule does not display an empty reminder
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
1. Rules card in GameFrame below the grid, visible to everyone, absent if the round has no rule.
2. Rules loaded by findOneForPlay() with the game.
3. Tests, GAME.md doc, visual check.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
"Rules" card added to GameFrame after the grid (outside the Full HD height imposed on the player side), label and coefficient (coefficient macro), styles in components/rules.css reusing rules-coefficient-cell. GameRepository::findOneForPlay() joins the rules of the round to keep the page's query count. Display order: that of the round's collection (no imposed sort). Tests in GameControllerTest, doc in docs/GAME.md (profiles, layout). Verified on screen on the player and referee sides, including at 375 px.
<!-- SECTION:NOTES:END -->

---
id: TASK-20
title: Allow entering the rules in the dashboard
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - regles-scoring
dependencies: []
documentation:
  - .backlog/docs/doc-1 - Scoring-rules-scale.md
priority: medium
type: feature
ordinal: 24000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The scoring rules are currently only listed in the "Scoring rules scale" document: the application does not know them. Referees must be able to enter and maintain the list of scoring rules in a "Rules" tab of their area, to then choose the ones that apply to each game.

Each rule is made of a measure and a coefficient, the number of points per unit of the measure, negative allowed. The score of a game will be the sum of the values of the measures multiplied by their coefficient.

Chosen rules:
- the rules computed by the application (validated squares, lines of 4 validated squares, lines of 5 validated squares) are predefined, with a fixed label: the referee neither creates nor deletes them, they only edit their coefficient;
- a line counts only once, in the highest category: a line of 5 validated squares counts among the lines of 5 squares, not among those of 4;
- "Squares revealed on request" (−50) is a free rule created by default;
- the referee creates the free rules themself: a measure written in their language and a coefficient; they will enter their value when the game is stopped;
- the rules are shared by all referees, like teams, bingos and games.

The rules displayed on the home page form a code of conduct for the players, unrelated to scoring: this task does not concern them.

**See also**
- TASK-21: Allow choosing the rules specific to each game
- TASK-37: Restrict the visibility of teams, bingos and games to referee groups
- TASK-43: Archive all the information related to a finished game
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 A "Rules" tab of the referee area lists the rules with their measure, their coefficient and the origin of their value (entered by the referee or computed by the application)
- [x] #2 The rules computed by the application (validated squares, lines of 4 validated squares, lines of 5 validated squares) exist by default, with a fixed label
- [x] #3 A referee can create a free rule by entering its measure and its coefficient, negative allowed
- [x] #4 A referee can edit the measure and the coefficient of a free rule, and only the coefficient of a computed rule
- [x] #5 A referee can delete a free rule after confirmation; deleting a computed rule is impossible and its disabled button explains why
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

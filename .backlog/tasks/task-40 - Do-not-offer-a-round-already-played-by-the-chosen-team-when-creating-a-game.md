---
id: TASK-40
title: Do not offer a round already played by the chosen team when creating a game
status: Done
assignee: []
created_date: 2026-10-10 01:53
updated_date: '2026-11-21T17:19:00Z'
labels:
  - gestion-parties
dependencies: []
priority: medium
type: enhancement
ordinal: 44000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
In the game creation form, the round list currently offers all the rounds, including those the chosen team has already played. A same team must not be able to replay the same round: once the team is chosen, only the rounds for which it does not yet have a game must be offered. A round already played by a team remains available to the other teams.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Once the team is chosen, the round list only offers the rounds for which this team does not yet have a game
- [x] #2 A round already played by a team remains offered to the other teams
- [x] #3 Saving a game for a team and round pair that already has a game is refused with an error message
- [x] #4 When editing a game, the round already associated with this game remains offered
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
`UniqueTeamRound` class constraint on `GameDto` (new `game` field = the edited game): the `UniqueEntity` of `Game` was never checked by the form, a duplicate ended in a 500 error. `TeamRepository::findPlayedRoundIdsIndexedById()` (grouping and indexing by team in DQL) feeds the `referee--game-form` Stimulus controller, which greys out the rounds already played by the chosen team and deselects the chosen round if it is one of them.
<!-- SECTION:NOTES:END -->

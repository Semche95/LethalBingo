---
id: TASK-28
title: >-
  Warn the referee when a team starts a round without having finished the
  previous one
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - rounds
dependencies: []
priority: medium
type: feature
ordinal: 32000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Each team must play all the rounds in order, but nothing currently signals that a game is about to start while the team has not finished its game of the previous round. The referee must be warned of it at the time of the start, without being blocked: they can still start the game. The progress of the other teams is not taken into account: one team can be at round 4 while another is at round 1.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 When starting a game whose team has not finished its game of the previous round, the referee sees a warning explaining why
- [x] #2 Despite the warning, the referee can start the game
- [x] #3 The progress of the other teams never triggers a warning
- [x] #4 The first round never triggers a warning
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
Design (to be validated before any code)

Rule
- Previous round: the round of the same season whose number is that of the game's round minus 1. The numbers of a season are continuous (BingoService::fillSeasonGaps fills the gaps), so it always exists for a number > 1.
- Round 1 of a season never triggers a warning, including in season 2 (the last round of the previous season is not looked at).
- Warning if the game's team has no finished game (finishedAt set) for the previous round: no game created, game not started or game in progress. Only the game's team counts, never the other teams.
- The warning never blocks: GameFrame::startGame and GameTimerService::start do not change.

Display (referee only, game not started)
- Without a warning: the "Start the game" button starts directly, as today.
- With a warning: the same button opens a ConfirmModal start-game-modal (status primary, confirmLabel "Start the game", confirmIcon player-play, liveAction startGame), whose text explains the reason: "Team X has not finished its game of round N: no game created / game not started / game in progress. Start anyway?".
- Player side: nothing changes, nothing is computed or sent.

Contracts
- App\Entity\PreviousRoundStatus enum (string, like TimerMode): NoGame, NotStarted, InProgress.
- GameRepository::findPreviousRoundGame(Game $game): ?Game: game of the same team for the round (round's season, number - 1), null if none. DQL, one query, join on g.round.
- GameService::previousRoundStatus(Game $game): ?PreviousRoundStatus: null if the round is 1 (no query) or if the previous game is finished; otherwise NoGame, NotStarted (startedAt null) or InProgress. GameRepository injected into GameService.
- GameFrame::getPreviousRoundStatus(): ?PreviousRoundStatus, read as computed in the template: null with no query if the game is started or if the user does not have ROLE_REFEREE.

Files
- src/Entity/PreviousRoundStatus.php (new, no schema change, so neither migration nor fixtures)
- src/Repository/GameRepository.php, src/Service/GameService.php, src/Twig/Components/GameFrame.php
- templates/components/GameFrame.html.twig: conditional Start button + modal

Reuse
- ConfirmModal (modal, Live action button), model of stop-game-modal; team/round join already used in GameRepository; createRound, createGame, createTeam helpers of ControllerTestCase.

Tests (PHPUnit)
- tests/Repository/GameRepositoryTest.php (new): finds the game of the same team at round N-1 of the same season; ignores that of another team, another season, another round.
- tests/Service/GameServiceTest.php: round 1 -> null; previous finished -> null; no game -> NoGame; not started -> NotStarted; in progress (including paused or at zero) -> InProgress; another team behind or ahead changes nothing.
- tests/Twig/GameFrameTest.php: referee with warning -> button targeting #start-game-modal and reason text; without warning -> direct startGame live button, no modal; player -> neither modal nor text; startGame starts the game even with a warning.
- tests/Twig/GameComponentsQueryCountTest.php: check that the ceilings hold (one more query only for the referee before the start).

Docs
- docs/GAME.md section 2 (Start: confirmation only in case of a warning, previous round rule), section 1 (guarantees: no blocking), section 8 (tests, GameRepositoryTest).

Corrections after review
- Uniqueness of (season, number) not guaranteed by the schema: findPreviousRoundGame becomes findPreviousRoundGames(Game): list<Game> (all the team's games at number N-1 of the season); warn only if none is finished (status taken from the most advanced one: in progress, otherwise not started, otherwise no game).
- Query count test of the GameFrame render (referee, game not started), ceiling including the added query; player side, no query added.
- Template: computed.previousRoundStatus; previous round number (round.number - 1) in the modal text.
- Extra tests: reset game (startedAt null) -> NotStarted; season 2 round 1 -> null.
- docs/GAME.md: fix "without confirmation" (section 2), plus sections 1 and 8.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Verified on screen (Acceptable Losses Department game, round 2, round 1 not started): the modal names the team, the previous round and the reason, and allows starting anyway. Independent verifier: compliant, 6 checks OK.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
Non-blocking warning at the start, in a ConfirmModal shown only if the team has finished no game of the previous round of the season; direct start otherwise.
<!-- SECTION:FINAL_SUMMARY:END -->

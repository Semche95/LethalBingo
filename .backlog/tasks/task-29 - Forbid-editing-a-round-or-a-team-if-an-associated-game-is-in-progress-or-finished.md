---
id: TASK-29
title: >-
  Forbid editing a round or a team if an associated game is in progress or
  finished
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - rounds
dependencies: []
priority: medium
type: feature
ordinal: 33000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Editing a round or a team also changes the games linked to it, including those already played or in progress, which distorts their course and result. A round or a team must no longer be editable as soon as an associated game is in progress or finished. Editing remains allowed as long as its associated games have not started.

**See also**
- TASK-43: Archive all the information related to a finished game
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 A round associated with a game in progress or finished can no longer be edited
- [x] #2 A team associated with a game in progress or finished can no longer be edited
- [x] #3 A round or a team whose associated games have not started remains editable
- [x] #4 The referee sees why the edit is refused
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
Rule
- A round (GameRound, "bingo" sheet) or a team (Team, members included) is locked as soon as one of its games has isReadOnly() (startedAt or finishedAt set), like the game form. A reset game (GameService::reset sets startedAt back to null) becomes not started again and no longer locks anything.
- Deletion out of scope: BingoController::delete and TeamController::delete already refuse it as soon as a game exists, even not started.
- Scoring rules (Rule) out of scope: their coefficient applies to the games played (docs/GAME.md), falls under TASK-43.

Contract
- src/Entity/HasStartedGameTrait.php trait, used by Team and GameRound (both have $games): hasStartedGame(): bool = $this->games->exists(fn ($k, Game $g) => $g->isReadOnly()). No mapping changed: neither migration nor fixtures.

Entry points locked on the server side
- Round: BingoController::handleForm, modeled on GameController::handleForm: $locked = $gameRound?->hasStartedGame() ?? false; createForm(..., ['disabled' => $locked]) (Symfony then ignores the submitted values) and saving only if !$locked. Covers number, season, rules (pills) and squares.
- Team: TeamForm (Live Component, public endpoint): instantiateForm with ['disabled' => locked]; save, addCollectionItem and removeCollectionItem throw BadRequestHttpException if $this->team?->hasStartedGame() (same response as GameController::delete on a started game).
- No other path modifies a round or a team (createEmptyRound and fillSeasonGaps create rounds, GameService::update only touches the game).

Display (AC #4), reuse
- Info alert with lock icon (Alert component, like referee/game/form.html.twig) at the top of the form: "This bingo is used by a game in progress or finished: it can no longer be edited." / "This team has a game in progress or finished: it can no longer be edited."
- Disabled fields: <fieldset disabled> around the form body, which also covers the hand-written fields (BingoCard squares in editMode, category selector, captain button, member add/remove).
- FormFooterActions :canSave="not locked" (Save button removed, like for a started game); the Delete button keeps its current state.
- Files: templates/referee/bingo/form.html.twig, templates/components/TeamForm.html.twig.

PHPUnit tests
- tests/Entity/TeamTest.php and GameRoundTest.php: hasStartedGame false without a game and with a not started game, true in progress and finished.
- tests/Controller/Referee/BingoControllerTest.php: edit refused (round unchanged, alert displayed) with a started game; edit accepted with a not started game.
- tests/Twig/TeamFormTest.php (InteractsWithLiveComponents): save refused on a locked team, team unchanged; save accepted otherwise.

Docs
- docs/GAME.md: section 2 (bingo and team locking as soon as the start, lifted by the reset) and "Server-side guarantees" (TeamForm::save and BingoController).

Checks: just test, lint:container, phpstan, cs, rector; visual check on https://lethalbingo.localhost (bingo sheet and team modal, locked and unlocked).

Additions after review
- TeamForm: #[IsGranted('ROLE_REFEREE')] also on addCollectionItem and removeCollectionItem; the lock guard comes before any access to formValues/getForm().
- Trait: @property Collection<int, Game> $games for PHPStan; hasStartedGame() is never called in lists (N+1).
- Forged POST on a locked bingo: 200 response without redirect, alert displayed, database unchanged.
- Extra tests: TeamFormTest covers addCollectionItem and removeCollectionItem (400 locked, OK otherwise); BingoControllerTest with a full forged POST (number, season, rules, square) on a locked round; unlocking after GameService::reset.
- docs/GAME.md: time at zero (game still in progress) also locks.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
The scoring rules (modified coefficient, deletion via RuleController) remain editable and still change the games played: deferred to TASK-43.

Verified on screen: bingo 17 and team Quota Ministry locked (padlock alert, disabled fields, no Save button). Independent verifier: compliant, 6 checks OK.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
A bingo or a team linked to a started or finished game can no longer be edited, on the server side (form disabled, Live actions refused) and on screen (padlock alert); resetting lifts the lock. The scoring rules remain editable (TASK-43).
<!-- SECTION:FINAL_SUMMARY:END -->

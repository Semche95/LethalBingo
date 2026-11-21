---
id: TASK-39
title: Add a demo mode to showcase the application without saving data
status: Done
assignee: []
created_date: 2026-10-09 23:03
updated_date: '2026-11-21T17:19:00Z'
labels:
  - preparation
  - ui
dependencies: []
priority: medium
type: feature
ordinal: 43000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
To showcase LethalBingo (demonstration, screenshots, onboarding), a demo mode is needed in which all the actions of the application remain possible, on the referee side as well as the player side: creating or editing games, teams and bingos, starting and stopping, revealing or validating squares, etc. None of these actions must be saved in the database: the demo leaves the data intact. The visitor must nevertheless see exactly what they would see in real use, in particular the confirmation messages, the modals and the error messages (form validation, action refused depending on the game state). It remains to define how this mode is entered (demo account, dedicated URL, environment variable) and how the changes are simulated for the duration of the session.

**Clarifications**
- The demo mode is enabled by an environment variable: the whole instance goes into demo mode (dedicated instance).
- Simulation: each request runs in a database transaction rolled back at the end of the request, and that is all (no periodic reset, nothing kept in session). The visitor sees confirmations, modals and error messages, but the effect of the action disappears from the next page (redirect, reload after a Mercure event): this is accepted.
- A message states that in demo mode no data is saved.
- Data: a dedicated and credible demo set (a few teams, bingos and games, including one in progress), in a Doctrine fixture group "demo", loaded by a dedicated just recipe on the demo instance.
- Login: the login page of the demo instance shows the credentials of a referee account and an administrator account of the demo set.
- Player side: the player link of a demo game opens normally; they do not see the effect of the referee's actions, since they are rolled back.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 A demo mode is accessible and clearly signaled in the interface
- [x] #2 All referee and player actions are doable in demo mode
- [x] #3 No action performed in demo mode writes to the database
- [x] #4 Confirmations, modals and error messages are displayed in demo mode as in real use
- [x] #5 The demo mode is enabled by an environment variable and each request runs in a rolled-back transaction
- [x] #6 A credible "demo" fixture set is loaded by a dedicated just recipe
- [x] #7 The login page of the demo instance shows the credentials of the demo accounts
- [x] #8 A message states that in demo mode no data is saved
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
User decision: transaction rollback only, the effect of an action disappears from the next page (accepted); a message states that no data is saved.

State: implementation committed (last commit b7119e1). The 3 remaining cases of review 3 are fixed (highlight just marked, Remember me after logging out of the other sessions, team created from the game form). Review PASS and Playwright visual check done. Done status and AC checkboxes left to the user.

Not committed, finished and verified (5 checks OK, 615 tests):
- tests/Twig/GameHistoryTest.php: unstable test fixed (actions before the start dated from startedAt).
- Malformed game link (cause of a 500): Game::setSlug() throws InvalidArgumentException outside 12 letters or digits; migration Version20261121161649 (VARCHAR(12) column + game_slug_format CHECK); tests adapted; docs/GAME.md up to date.

Continuation of the orchestration (orchestrate-tasks): TASK-35 then TASK-34, only with the user's green light; TASK-32, 33 and 43 excluded. Phase 0 decisions: project commit format, Playwright visual check by the orchestrator after each PASS (visual defect = FAIL), never push or change branch.
<!-- SECTION:NOTES:END -->

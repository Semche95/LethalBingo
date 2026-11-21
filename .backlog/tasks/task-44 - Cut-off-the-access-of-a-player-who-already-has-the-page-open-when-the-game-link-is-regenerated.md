---
id: TASK-44
title: >-
  Cut off the access of a player who already has the page open when the game
  link is regenerated
status: Done
assignee: []
created_date: '2026-11-21T10:24:00Z'
updated_date: '2026-11-21T17:19:00Z'
labels:
  - game-management
dependencies: []
priority: medium
type: bug
ordinal: 48000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Regenerating the unique link of a game is meant to exclude someone who should no longer follow it. Today, a player who kept the page open is not excluded: at the next page refresh (machine waking up, network reconnection), they receive the new link and keep following the game. The hidden squares stay masked for them: this is not a content leak, it is the revocation that does not work.

**See also**
- TASK-6: Add a button to regenerate a game's unique link
- TASK-31: Allow displaying the visible squares of the bingo before the game starts

**Clarifications**
- As soon as the link is regenerated, a player page open with the old link refreshes immediately and thus shows the usual 404 page, since the old link is no longer valid.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 After the link is regenerated, a player page open with the old link no longer receives any update of the game (squares, timer, title)
- [x] #2 A player page open with the old link can no longer obtain the new link
- [x] #3 The logged-in referee keeps following the game normally after the regeneration
- [x] #4 As soon as the link is regenerated, a player page open with the old link refreshes and shows the 404 page
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [ ] #1 Every new class in `src/Service/`, `src/Controller/` or `src/Repository/` comes with its test
- [ ] #2 Every entity change comes with its migration and updated fixtures
- [ ] #3 The docs affected by the change (`docs/`, `AGENTS.md`, `.claude/`) are updated
- [ ] #4 `just test` passes
- [ ] #5 `just sf lint:container` passes
- [ ] #6 `just phpstan` passes
- [ ] #7 `just cs` passes
- [ ] #8 `just rector` passes
<!-- DOD:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Orchestration stopped after 3 verifications. Last reviewer report (FAIL, point 6 docs): docs/GAME.md:148 still says that only GameService::refreshGameFrame() publishes, whereas regenerateSlug() publishes gameLinkRevoked on the old topic; docs/SECURITY.md:90 same sentence, and the Mercure/player access section does not describe the revocation (slug in the signed Live state via GameLinkHydrationExtension, 404 for non-referees, app_referee_game_play route by id). Points 1 to 5 and 7 satisfied. Not verified end to end: the update of data-game--game-frame-mercure-url-value on Live reload (simulated in Vitest). Minor defect: after a missed revocation, the referee's address bar keeps the old slug (F5 = 404). Visual check not done.

Resumed: docs/GAME.md and docs/SECURITY.md fixed, review PASS. Visual check on lethalbingo.localhost: the player page open on the old link goes to 404 as soon as it is regenerated, the referee game page is sent to the new link and listens to the new topic, no console error.
<!-- SECTION:NOTES:END -->

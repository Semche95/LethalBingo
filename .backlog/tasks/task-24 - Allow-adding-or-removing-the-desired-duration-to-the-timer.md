---
id: TASK-24
title: Allow adding or removing the desired duration to the timer
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - timer
dependencies: []
priority: medium
type: feature
ordinal: 28000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
During a game, the referee can only add or remove time on the timer in steps of one minute. They must be able to add or remove the duration they want in one go. The current buttons that set the timer to predefined values are only for development and are not displayed in production: they do not replace this input, which must be available to every referee in production.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The referee can enter a duration and add it to the timer
- [x] #2 The referee can enter a duration and remove it from the timer
- [x] #3 The input is available in production, for every referee
- [x] #4 The remaining time is updated live for the players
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

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Single "Adjust time" input (proposal B of .claude/maquettes/task-24-timer.html) that replaces the ±1 minute buttons: min:s field or minutes only (1:00 by default), parsed on the server side in GameTimer::parseDuration(), invalid or zero input reported without changing the time. Panel opened and closed by game_timer_adjust_controller.ts (the Bootstrap dropdown JS is not loaded). Verified in the browser: add, remove, error, Escape, live update on the player side.
<!-- SECTION:NOTES:END -->

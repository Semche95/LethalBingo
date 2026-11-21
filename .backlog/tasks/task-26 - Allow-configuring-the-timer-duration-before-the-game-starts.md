---
id: TASK-26
title: Allow configuring the timer duration before the game starts
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - timer
dependencies: []
priority: medium
type: feature
ordinal: 30000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The timer duration is currently fixed at one hour for all games. The referee must be able to choose the timer duration of each game before it starts, or do without it entirely for a game with no time limit.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The default duration is 1h30
- [x] #2 The timer can be completely disabled
- [x] #3 The timer duration is set when creating or editing a game, as long as it has not started
- [x] #4 The game timer starts with the chosen duration
- [x] #5 The duration is entered in two separate fields, hours and minutes (from 0 to 59)
- [x] #6 The maximum duration (99 h 59 min) is shown in the form
- [x] #7 The usual durations (0h30, 1h, 1h30, 2h, 2h30, 3h) can be selected in one click
- [x] #8 A finished game with no time limit shows its duration on the game page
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
1. TimerMode enum (Countdown, Stopwatch) and Game fields: timerMode, countdownDurationSeconds (5400), pausedAt, pausedDurationSeconds; migration (started games 3600 s, others 5400 s).
2. GameDto and GameFormType: "Limit the time" checkbox and h:min duration (1:30 by default), conversion in GameService.
3. GameTimerService: one branch per mode (start, pause, resume, stop, isTimeUp, adjustment refused in stopwatch mode).
4. GameTimer: "Elapsed time" label, no adjustment or alert in stopwatch mode, pause and highlights kept; game duration for the countdown alerts.
5. Fixtures, docs/TIMER.md, PHPUnit and Vitest tests.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Decisions: with no time limit, the block shows the time elapsed since the start, pauses deducted, with pause and highlights kept. The stopwatch has its own columns (pausedAt, pausedDurationSeconds), never those of the countdown. Duration entered in h:min format.

Done: TimerMode enum and columns dedicated to the stopwatch (migration Version20261112203921), "Limit the time" checkbox and h:min duration in the form, per-mode branches in GameTimerService and game_timer_controller, section 8 of docs/TIMER.md. Verified in the browser: format error, switch to stopwatch, start, pause and resume (pauses deducted), 1:30 countdown before the start.

Hours only (2 or 2:) completed with :00 when leaving the field (completeDurationInput in assets/utils.ts, shared with the time adjustment) and accepted by GameDto; verified in the browser.

Input replaced by two integer fields, hours (0 to 99) and minutes (0 to 59), without converting minutes to hours; maximum 99 h 59 min shown under the fields; buttons for the usual durations (GameDto::COUNTDOWN_PRESETS) that fill the fields and tick the checkbox. The h:min completion is removed. Verified in the browser (3h preset saved, zero duration refused).

Finished game with no time limit: "Game duration" in place of the timer block (GameTimerService::elapsedSeconds, GameFrame::getStopwatchDurationSeconds), visible to the referee and the players; verified in the browser (01:46:50 for 2026-10-20 02:03:12 → 03:50:02).
<!-- SECTION:NOTES:END -->

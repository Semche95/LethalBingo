---
id: TASK-42
title: Report an error when a timer sound is missing
status: Done
assignee: []
created_date: '2026-11-05T14:49:00Z'
updated_date: '2026-11-21T17:19:00Z'
labels:
  - timer
dependencies: []
priority: low
type: bug
ordinal: 46000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
When a timer alert sound (threshold beep or end sound) is missing or unreadable, the timer currently ignores it without reporting anything: the missing sound goes unnoticed until the day of the game. The timer specification requires a missing sound to trigger an error, without interrupting the timer or the game, since the sound is not critical.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 A missing or unreadable alert sound triggers an error in the browser console instead of being silently ignored, with no message displayed to the referee or the players
- [x] #2 Despite this error, the countdown, the threshold color and the other sounds keep working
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
Expected behavior
- When the timer loads (connect() of the controller), each sound (start.mp3, interval.mp3, end.mp3) is downloaded and decoded as today. If it is missing (non-OK HTTP response, network) or unreadable (decoding refused), an error is written to the browser console as soon as the page loads, one per file, with its URL and the cause.
- Purely technical error: no toast or message displayed to the referee or the players.
- The missing sound is still skipped at playback (play() and schedule() already skip it): the countdown, the threshold color and the other sounds keep working.

Contracts
- TimerSound.load() (assets/controllers/game/game_timer_sound.ts): throws an error if response.ok is false (before, a 404 only failed at the decoding of the HTML body); the catch calls console.error(`Timer sound missing or unreadable: <url>`, cause) then returns null as before. No exception propagated.
- console.error directly in TimerSound: it is the one that loads the sounds, no new parameter or callback; testable with a spy on console.error.
- game_timer_controller.ts unchanged.

Modified files
- assets/controllers/game/game_timer_sound.ts
- assets/tests/game_timer_sound.test.ts, assets/tests/game_timer_controller_sound.test.ts (fetch stubs with ok: true)
- docs/TIMER.md

Tests (Vitest)
- game_timer_sound.test.ts: unreachable sound or 404 → console.error called once with the URL; 404 → no decoding; decoding refused → console.error once; a failing sound prevents neither playing nor scheduling the others; no call when everything loads.
- game_timer_controller_sound.test.ts: end.mp3 in 404 → a single console error naming the file, no toast, the countdown goes to 00:04:59 with its color and the interval.mp3 beep is played.
- Then the lethalbingo-checks skill.

Docs
- docs/TIMER.md section 5 "Missing sound" (console error at load, nothing on screen), section 6 (verification scenario: blocked sound URL), section 7 (summary).

Visual check
- On https://lethalbingo.localhost, player page and referee page, block a sound URL (Playwright route, as 404): one console error, no message on screen, timer and other sounds intact.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Design written in the plan, implementation waiting for three user decisions:
1. Error display: existing error toast (closes by itself after 4 s) or fixed message in the timer panel?
2. Who sees the error: players too, or only the referee and the administrator?
3. Also write the error to the browser console (console.error)?

User decisions: the error is purely technical, written only to the browser console (console.error); no message displayed to the referee or the players, who could do nothing about it.

Verified in the browser: interval.mp3 in 404 on the player page gives a single console error naming the file, no toast, timer displayed. Independent verifier: compliant, 6 checks OK.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
A missing or unreadable timer sound writes an error to the browser console at load (one per file), without displaying anything; the sound is skipped and the timer continues.
<!-- SECTION:FINAL_SUMMARY:END -->

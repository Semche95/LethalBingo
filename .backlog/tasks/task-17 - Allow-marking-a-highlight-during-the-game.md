---
id: TASK-17
title: Allow marking a highlight during the game
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - historique
dependencies: []
priority: medium
type: feature
ordinal: 21000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
During a game, the referee has no way to flag a notable moment (spectacular play, turnaround, burst of laughter) to find it again later. They must be able to mark a highlight at the moment it happens, including during a pause, add an optional note afterwards, delete a highlight marked by mistake, and find the list of the highlights already marked during the game. These moments are used to edit the final video once the game is over: they must be timestamped to the second, in real time and in time elapsed since the game started, without deducting pauses since the video recording continues during pauses. They are also displayed in the game history.

In the timer bar, after the pause button, two icon buttons separate the two uses: a bookmark button marks the highlight in one click and immediately opens the highlights list, with the cursor placed in the note of the new highlight so it can be written without an extra click, and a list button, which shows the number of highlights, opens that same list. The outside click that closes the list also acts on its target, so as not to cost an extra click when no note is wanted. In this list, a note can be added or edited for each highlight, saved while typing like the game notes, and a highlight can be deleted, after a confirmation shown in its row, with no modal window or popover. As long as no highlight exists, the list button is disabled and its tooltip says so. Once the game is finished, the list stays viewable but not editable. Resetting the game deletes its highlights, like the rest of its actions. The feature is reserved for the referee: players only see the bingo squares, read-only.

**See also**
- TASK-19: Display the action history to the right of the bingo with the highlights
- TASK-41: Allow editing the highlights after the game ends
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The referee can mark a highlight during a game in progress, including during a pause
- [x] #2 Each highlight keeps, to the second, the real time and the time elapsed since the game started, without deducting pauses, taken at the click on the bookmark button
- [x] #3 Highlights are reserved for the referee: players can neither mark nor see them
- [x] #4 A bookmark icon button, placed after the pause button in the timer bar, marks the highlight in one click and immediately opens the highlights menu, with the cursor placed in the note field of the highlight just marked
- [x] #5 A list icon button, placed after the bookmark button, shows a badge with the number of highlights of the game
- [x] #6 The bookmark and list buttons show their tooltip immediately, without delay: "Mark a highlight" and "Highlights"
- [x] #7 After marking, the badge is updated and the new highlight appears at the top of the open list, with its elapsed time, without a toast
- [x] #8 The list button opens a menu, closed by an outside click or by Escape, which lists the highlights of the game from the most recent to the oldest, with their elapsed time
- [x] #9 The outside click that closes the highlights menu also acts on the targeted element (for example a bingo square or the pause button), without an extra click
- [x] #10 In this list, each highlight has an optional note field, which the referee can fill in or edit at any time during the game, saved while typing like the game notes
- [x] #11 The highlights list scrolls when it exceeds the height of the menu
- [x] #12 In this list, each highlight has a trash button that replaces its row, with no modal window or popover and without changing the row height, with "Delete 00:12:20?" (its elapsed time) with "Cancel" and "Delete". "Delete" removes the highlight and updates the badge; "Cancel" or Escape restore the row
- [x] #13 As long as no highlight exists, the list button is disabled, without a badge, and its immediate tooltip says "No highlight"
- [x] #14 Once the game is finished, the bookmark button disappears and the referee can still view the highlights list, without editing the notes or deleting a highlight
- [x] #15 Resetting the game deletes all its highlights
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
1. `GameHighlight` entity (game, real time, elapsed time, note), migration, fixtures.
2. Referee controller: mark, save the note, delete, refused outside a game in progress.
3. `GameHighlights` Twig component in the timer bar (game in progress) and in the grid footer (finished game, read-only).
4. Stimulus controller: menu, notes saved while typing, delete confirmation in the row.
5. Game reset, tests.
<!-- SECTION:PLAN:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
`GameHighlight` entity: `markedAt` (real time, to the second) and `elapsedSeconds` computed at creation from `startedAt`, without deducting pauses; `Game::getHighlights()` sorted from the most recent to the oldest. `ON DELETE CASCADE` foreign key; `GameService::reset()` also deletes the highlights.
`Referee\GameHighlightController`: `POST /referee/game/{id}/highlight` (returns the `components/GameHighlights/_row.html.twig` row, inserted at the top of the list), `/referee/game/highlight/{id}/note` (`GameHighlightNoteDto` via `MapRequestPayload`, empty note = null) and `/delete`. CSRF token `game-highlights-<id>` in the `X-CSRF-Token` header, 400 if the game is not in progress.
Anonymous `GameHighlights` component (`data-live-ignore`, so that a timer re-render does not put the server state back over the list). Menu opened by `game_highlights_controller.ts` rather than by the Bootstrap dropdown: the tooltip of the disabled button is carried by a wrapping `span`, and the outside click closes the menu without being stopped, so it reaches its target. "No highlight" / "Highlights" tooltip updated with `Tooltip.setContent`. `initTooltips` switches to `getOrCreateInstance` so as not to create two tooltips on the same element.
Limit: a highlight marked by another referee only appears when the page is reloaded (no Mercure broadcast).
Verified on https://lethalbingo.localhost: empty state, marking (badge, focus in the note), note saved, delete confirmation at constant height, Escape, outside click that acts on its target, scrolling, marking during a pause, finished game read-only.

Tooltips and Live Component re-rendering: a Live Component keeps the attributes modified in JS and puts them back on the element of its next render, including those set by Bootstrap (`title` moved to `data-bs-original-title`, `aria-describedby`). The pause button, once turned into "Resume the game", kept the "Pause" bubble, which stayed displayed. Fix: `IconButton` passes its text as `data-bs-title` (read by Bootstrap without modifying an attribute) and as `aria-label`; `bootstrap.ts` listens to `live:connect` before Stimulus starts (`app_controller` is loaded lazily and would miss the components) and, for each component, destroys its tooltips on `render:started` and recreates them on `render:finished`; `disposeTooltips` also removes `aria-describedby`.
<!-- SECTION:NOTES:END -->

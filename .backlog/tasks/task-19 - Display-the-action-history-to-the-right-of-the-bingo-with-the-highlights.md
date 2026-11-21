---
id: TASK-19
title: Display the action history to the right of the bingo with the highlights
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - historique
dependencies:
  - TASK-17
  - TASK-18
priority: medium
type: feature
ordinal: 23000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The referee does not see the course of a game: which squares were revealed, hidden, validated or invalidated, and when. A history displayed to the right of the bingo, reserved for the referee, must list these actions in chronological order, with the highlights marked during the game, to follow the game live and then review it once finished.

According to the validated mockup, the history is a panel fixed in the right margin of the page, like the comments of a document: it takes no width from the bingo grid. On a screen too narrow to keep it next to the grid, it is collapsed and opens on demand from a "History" button.

Items go from the oldest to the most recent, the most recent at the bottom. Each row gives the time elapsed since the start, with the time of day below, an icon whose color depends on the type of action, the square (coordinate and label) and the action (revealed, hidden, validated or invalidated). Highlights stand out on a yellow background and show their note, or "No note".

Before the start, the referee can already reveal and hide squares. These actions have no elapsed time: only their time of day is shown, in gray. Once the game is started, a "Game start" separator followed by the start time separates them from the following actions.

The panel header shows the number of items and the game state: "Game not started" (gray dot), "Game in progress" (animated green dot) or "Game finished" (no dot). With no action at all, the panel shows a message explaining what will appear in it.

**See also**
- TASK-17: Allow marking a highlight during the game
- TASK-18: Keep the date of every action performed on a square
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 The history is a panel fixed to the right of the page that does not reduce the width of the bingo grid
- [x] #2 On a screen too narrow, the panel is collapsed and opens and closes from a "History" button
- [x] #3 Every action on a square appears in it with its date, the square concerned (coordinate and label) and the action type (revealed, hidden, validated, invalidated), with an icon in a color specific to each type
- [x] #4 Items go from the oldest to the most recent, the most recent at the bottom and visible without scrolling
- [x] #5 Each item after the start shows the time elapsed since the start (pauses and time spent at zero included) with the time of day below, and the full date on hover
- [x] #6 Actions made before the start only show their time of day, in gray, and a "Game start" separator with the start time separates them from the following actions
- [x] #7 Highlights appear in it at their chronological place, emphasized, with their note or "No note"
- [x] #8 The header shows the number of items and the game state: "Game not started", "Game in progress" or "Game finished"
- [x] #9 With no action at all, the panel shows a message explaining what will appear in it
- [x] #10 The history updates live during the game
- [x] #11 The history stays viewable once the game is finished
- [x] #12 The history is only visible to the referee and is never sent to the players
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
Done:
- `GameHistory` Live component (templates/components/GameHistory.html.twig), displayed in `GameFrame` only for ROLE_REFEREE; its default action requires ROLE_REFEREE, so there is no re-render for a player.
- Actions read by `GameSquareActionRepository::findByGameWithSquare` (one query, square joined), highlights by `game.highlights`; merge and chronological sort in the template.
- Refreshed live by Mercure on `gameFrameRefresh`, `bingoCardRefresh` (actions on squares, start, stop, reset) and the new `gameHistoryRefresh` event, published by `GameHighlightController` when a highlight is added, noted and deleted.
- `game--game-history` Stimulus controller: drawer under 1500px, scrolling to the most recent item, highlighting of items that arrived live.
- Mockup CSS in assets/app.css; `elapsed` macro shared with the highlights list.
- Actions before the start (reveal, hide) were already recorded by `GameSquareService`.
- Tests: GameSquareActionRepositoryTest, GameHistoryTest (order, separator, states, empty state, refusal for a player), query count of the re-render; query limit of the referee page raised from 8 to 9.

Deviation from the mockup: the mockup does not have the fixed "Edit game" and "Home" buttons at the top right. Above 1500px, the panel covered them: they are shifted to the left of the panel (class `game-top-actions-beside-history`).

Verified with Playwright (yippee) at 1600px and 1280px: empty, not started, in progress and finished states, live update, drawer open and closed. Player page without a session: no trace of the history.

To be verified by the user: rendering and behavior validated against the mockup, and the shift of the top buttons above 1500px.

Shift of the top buttons to the left of the panel validated by the user.
<!-- SECTION:NOTES:END -->

## Final Summary

<!-- SECTION:FINAL_SUMMARY:BEGIN -->
Referee-only history panel, to the right of the bingo (drawer under 1500px): actions on squares and highlights in chronological order, start separator, time elapsed since the start, live update through Mercure, never sent to the players.
<!-- SECTION:FINAL_SUMMARY:END -->

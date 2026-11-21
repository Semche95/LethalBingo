---
id: TASK-30
title: Prepare an SQL script of the season 1 data for going live
status: Done
assignee: []
created_date: 2026-09-30 16:16
updated_date: '2026-11-21T17:19:00Z'
labels:
  - preparation
dependencies: []
priority: medium
type: task
ordinal: 34000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The season 1 data (bingos of the Excel file, rules, teams, round 1 games) must be in production, but the app is generic: they do not go through the migrations. An unversioned SQL script, run once at go-live, inserts them without re-entering anything.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 An unversioned SQL script inserts the squares of each bingo of the Excel file
- [x] #2 The label, category and position of each square match the Excel file
- [x] #3 The script applies in one transaction on a migrated database without altering the other data
- [x] #4 No season 1 data is in a migration or in the git history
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
Script .claude/scripts/season-1.sql (unversioned), with the psql command for prod at the top: 4 season 1 bingos (labels and positions from the grid screenshots, spelling corrected, categories from the workbook or proposed), rules of each round (2 free rules created: "Consecutive days" 100, "Maximum money ($)" 1), teams A to D with their members, 4 finished round 1 games (validated squares, squares revealed for teams A and C, days and revealed squares as rule values). To be run only once, after the migrations, on a database with no season 1.

Verified on a fresh migrated test database: 25 squares per round, 3 members and 1 captain per team, points 2500, 2200, 3900, 3700, identical to the video.

Actual start date unknown: 2024-02-20 20:00 is kept (it is only used for display and history, not for points).
<!-- SECTION:NOTES:END -->

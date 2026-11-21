---
id: TASK-13
title: Check the synchronization of the referee's computer clock with the server's
status: Done
assignee: []
created_date: 2026-09-30 16:15
updated_date: '2026-11-21T17:19:00Z'
labels:
  - timer
dependencies: []
ordinal: 17000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Avoid any timer offset between the referee's computer and the server.
<!-- SECTION:DESCRIPTION:END -->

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

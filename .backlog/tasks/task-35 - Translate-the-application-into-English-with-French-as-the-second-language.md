---
id: TASK-35
title: Translate the application into English with French as the second language
status: Done
assignee: []
created_date: 2026-10-02 23:06
updated_date: '2026-11-21T17:30:00Z'
labels:
  - ui
  - translation
dependencies:
  - TASK-39
priority: low
type: feature
ordinal: 39000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
The interface and part of the source files (texts, comments) are currently in French. The application must become fully translatable: English will become the default language, for the interface as well as for the source files, and French will remain available for the users who choose it.

**Clarifications**
- Default language: that of the browser (Accept-Language), English if it is neither English nor French. An EN/FR switcher in the header, also available to the players, allows changing it and remembers the choice in a cookie.
- Everything moves to English: code, texts and comments of the source files, docs/, README, AGENTS.md, CLAUDE.md, .claude/ and .backlog/ (tasks and documents); the "language of the tasks" rule of AGENTS.md moves to English.
- One set of fixtures per language (dev and demo of TASK-39): `just fixtures` loads English by default, `just fixtures fr` loads French (Doctrine fixture groups).
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 All the interface texts go through the translation system
- [x] #2 English is the default language of the interface
- [x] #3 French remains available and selectable
- [x] #4 The texts and comments of the source files are in English
- [x] #5 The README no longer mentions a French-only interface
- [x] #6 The default language follows that of the browser and an EN/FR switcher remembered in a cookie allows changing it, players included
- [x] #7 Docs, AGENTS.md, CLAUDE.md, .claude/ and .backlog/ are in English
- [x] #8 One set of fixtures per language (dev and demo) is chosen by a just fixtures parameter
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
2026-11-21 orchestration stopped before any change: the implementer is waiting for the validation of its design (translations/ files for messages, validators, security in en/fr; LocaleListener cookie then Accept-Language then en; LocaleController POST /locale/{locale} with CSRF; LocaleSwitcher component; fixture groups default-en/default-fr/demo-en/demo-fr and lang parameter of just fixtures and just demo-fixtures; JS texts passed through data-* attributes). Open questions: splitting the task into steps (infrastructure and language choice, templates and PHP messages, fixtures, comments and code, .claude and .backlog docs); in-place rewriting of the existing tasks and documents of .backlog/.

2026-11-21: done in 6 steps (fadf2ee..260e13d) plus 2 correction rounds (cc664f6 French comments, 698c318 player page language switcher). Review 3 PASS, Playwright visual check OK in EN and FR.
<!-- SECTION:NOTES:END -->

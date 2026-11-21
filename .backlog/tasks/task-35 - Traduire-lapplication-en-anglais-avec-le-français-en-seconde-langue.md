---
id: TASK-35
title: Traduire l'application en anglais avec le français en seconde langue
status: To Do
assignee: []
created_date: 2026-10-02 23:06
updated_date: '2026-11-21T11:22:00Z'
labels:
  - ui
  - traduction
dependencies:
  - TASK-39
priority: low
type: feature
ordinal: 39000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
L'interface et une partie des fichiers sources (textes, commentaires) sont aujourd'hui en français. L'application doit devenir entièrement traduisible : l'anglais deviendra la langue par défaut, aussi bien pour l'interface que pour les fichiers sources, et le français restera disponible pour les utilisateurs qui le choisissent.

**Clarifications**
- Langue par défaut : celle du navigateur (Accept-Language), l'anglais si elle n'est ni anglaise ni française. Un sélecteur EN/FR dans l'en-tête, disponible aussi pour les joueurs, permet de changer et mémorise le choix en cookie.
- Tout passe en anglais : code, textes et commentaires des fichiers sources, docs/, README, AGENTS.md, CLAUDE.md, .claude/ et .backlog/ (tâches et documents) ; la règle « langue des tâches » d'AGENTS.md passe à l'anglais.
- Un jeu de fixtures par langue (dev et démo de TASK-39) : `just fixtures` charge l'anglais par défaut, `just fixtures fr` le français (groupes de fixtures Doctrine).
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 Tous les textes de l'interface passent par le système de traduction
- [ ] #2 L'anglais est la langue par défaut de l'interface
- [ ] #3 Le français reste disponible et sélectionnable
- [ ] #4 Les textes et commentaires des fichiers sources sont en anglais
- [ ] #5 Le README ne mentionne plus une interface uniquement en français
- [ ] #6 La langue par défaut suit celle du navigateur et un sélecteur EN/FR mémorisé en cookie permet de la changer, joueurs compris
- [ ] #7 Docs, AGENTS.md, CLAUDE.md, .claude/ et .backlog/ sont en anglais
- [ ] #8 Un jeu de fixtures par langue (dev et démo) se choisit par un paramètre de just fixtures
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [ ] #1 Toute nouvelle classe de `src/Service/`, `src/Controller/` ou `src/Repository/` est accompagnée de son test
- [ ] #2 Tout changement d'entité est accompagné de sa migration et des fixtures mises à jour
- [ ] #3 Les docs concernées par le changement (`docs/`, `AGENTS.md`, `.claude/`) sont mises à jour
- [ ] #4 `just test` passe
- [ ] #5 `just sf lint:container` passe
- [ ] #6 `just phpstan` passe
- [ ] #7 `just cs` passe
- [ ] #8 `just rector` passe
<!-- DOD:END -->

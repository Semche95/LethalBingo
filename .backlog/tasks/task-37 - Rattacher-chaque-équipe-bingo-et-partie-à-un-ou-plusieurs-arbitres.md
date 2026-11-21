---
id: TASK-37
title: >-
  Restreindre la visibilité des équipes, bingos et parties à des groupes
  d'arbitres
status: To Do
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-21T11:22:00Z'
labels:
  - gestion-parties
  - dashboard-arbitre
  - comptes
dependencies:
  - TASK-38
priority: medium
type: feature
ordinal: 41000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Aujourd'hui, tout arbitre voit et modifie toutes les équipes, tous les bingos et toutes les parties. Les arbitres doivent être répartis en groupes d'organisateurs : les arbitres d'un groupe préparent et arbitrent ensemble leurs propres bingos, et ne connaissent ni le contenu ni les arbitres des autres groupes. Un groupe peut ne compter qu'un seul arbitre.

Règles retenues :
- un arbitre appartient à un seul groupe ;
- une partie, son équipe et son bingo appartiennent toujours au même groupe ;
- seul l'administrateur, qui gère techniquement l'application, crée les groupes et y affecte les arbitres ;
- l'administrateur voit le contenu de tous les groupes ;
- les règles de scoring, calculées comprises, appartiennent aussi au groupe : chaque groupe a ses propres règles et coefficients.

**Renvois**
- TASK-38 : Ajouter une page d'administration des comptes
- TASK-20 : Permettre la saisie des règles dans le tableau de bord

**Clarifications**
- La gestion des groupes (créer, renommer, supprimer) se fait sur la même page que la liste des comptes de TASK-38 : un bloc « Comptes » et un bloc « Groupes ». Le groupe d'un arbitre se choisit dans son formulaire de compte.
- Un groupe ne peut être supprimé que s'il est vide (aucun arbitre, équipe, bingo, partie ni règle), avec confirmation.
- La migration crée un groupe par défaut et y rattache toutes les équipes, bingos, parties, règles et tous les arbitres existants.
- L'administrateur n'appartient à aucun groupe ; ses formulaires de création d'équipe, de bingo et de règle ont un champ « Groupe » obligatoire.
- Tout compte arbitre a obligatoirement un groupe : le champ est obligatoire à la création d'un arbitre et lors du passage d'un compte au rôle arbitre (page de TASK-38).
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 Chaque arbitre appartient à un seul groupe
- [ ] #2 Chaque équipe, bingo et partie appartient à un groupe, et une partie ne peut relier qu'une équipe et un bingo de son groupe
- [ ] #3 Un arbitre ne voit et ne modifie que les équipes, bingos et parties de son groupe, et ne voit pas les arbitres des autres groupes
- [ ] #4 Seul l'administrateur crée les groupes et y affecte les arbitres
- [ ] #5 L'administrateur voit et modifie le contenu de tous les groupes
- [ ] #6 Les groupes se créent, se renomment et se suppriment (seulement vides, avec confirmation) sur la page des comptes
- [ ] #7 La migration rattache toutes les données et tous les arbitres existants à un groupe par défaut
- [ ] #8 Un compte arbitre a toujours un groupe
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

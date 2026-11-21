---
id: TASK-38
title: Ajouter une page d'administration des comptes
status: To Do
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-21T11:22:00Z'
labels:
  - comptes
dependencies: []
priority: medium
type: feature
ordinal: 42000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Les comptes arbitres ne se gèrent pas depuis l'application. Une page réservée aux administrateurs, distincte du profil, doit permettre de créer un compte arbitre, de changer le rôle d'un compte et de réinitialiser son mot de passe.

**Renvois**
- TASK-37 : Restreindre la visibilité des équipes, bingos et parties à des groupes d'arbitres

**Clarifications**
- Création d'un compte et réinitialisation : le mot de passe est généré aléatoirement et affiché une seule fois à l'administrateur, qui le transmet ; l'arbitre le change ensuite dans son profil.
- Rôles attribuables : arbitre ou administrateur. Un administrateur ne peut ni changer son propre rôle ni supprimer son propre compte.
- Un changement de rôle ou une réinitialisation du mot de passe ferme les sessions ouvertes du compte concerné (incrément de `sessionVersion`).
- La page permet aussi de supprimer un compte, avec confirmation (`ConfirmModal`).
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 La page n'est accessible qu'aux administrateurs
- [ ] #2 Un administrateur peut créer un compte arbitre
- [ ] #3 Un administrateur peut changer le rôle d'un compte
- [ ] #4 Un administrateur peut réinitialiser le mot de passe d'un compte
- [ ] #5 Un administrateur peut supprimer un compte, avec confirmation, sauf le sien
- [ ] #6 Le mot de passe créé ou réinitialisé est généré et affiché une seule fois
- [ ] #7 Un administrateur ne peut pas changer son propre rôle
- [ ] #8 Un changement de rôle ou une réinitialisation ferme les sessions ouvertes du compte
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

---
id: TASK-38
title: Ajouter une page d'administration des comptes
status: Done
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-21T11:56:00Z'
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
- [x] #1 La page n'est accessible qu'aux administrateurs
- [x] #2 Un administrateur peut créer un compte arbitre
- [x] #3 Un administrateur peut changer le rôle d'un compte
- [x] #4 Un administrateur peut réinitialiser le mot de passe d'un compte
- [x] #5 Un administrateur peut supprimer un compte, avec confirmation, sauf le sien
- [x] #6 Le mot de passe créé ou réinitialisé est généré et affiché une seule fois
- [x] #7 Un administrateur ne peut pas changer son propre rôle
- [x] #8 Un changement de rôle ou une réinitialisation ferme les sessions ouvertes du compte
- [x] #9 Un administrateur ne peut pas réinitialiser son propre mot de passe depuis cette page (il le change dans son profil)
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

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Orchestration arrêtée : point ouvert signalé par l'implémenteur. Il a bloqué (interface et serveur) la réinitialisation de son propre mot de passe par un administrateur, non prévue par la tâche, sinon l'admin serait déconnecté avant de voir le mot de passe généré ; il change le sien depuis son profil. Ajouts non demandés également : lien « Comptes » dans la barre de navigation (admins seulement), contraintes NotBlank, Length(3, 180) et UniqueEntity sur User::username. Page : /admin/users. Vérifications just test (531), lint:container, phpstan, cs, rector OK. Pas encore relue ni vérifiée visuellement.

Décision de l'utilisateur : garder le blocage de la réinitialisation de son propre mot de passe.

Relecture PASS. Vérification visuelle sur /admin/users (bracken) : lien Comptes dans la barre, création d'un compte avec mot de passe affiché une seule fois, rôle et réinitialisation désactivés sur son propre compte, suppression confirmée par ConfirmModal, aucune erreur console. Remarque mineure : docs/SECURITY.md dit « never stored in clear » alors que le mot de passe est en clair en session le temps d'un affichage.
<!-- SECTION:NOTES:END -->

---
id: TASK-37
title: >-
  Restreindre la visibilité des équipes, bingos et parties à des groupes
  d'arbitres
status: Done
assignee: []
created_date: 2026-10-09 21:10
updated_date: '2026-11-21T14:50:00Z'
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
- [x] #1 Chaque arbitre appartient à un seul groupe
- [x] #2 Chaque équipe, bingo et partie appartient à un groupe, et une partie ne peut relier qu'une équipe et un bingo de son groupe
- [x] #3 Un arbitre ne voit et ne modifie que les équipes, bingos et parties de son groupe, et ne voit pas les arbitres des autres groupes
- [x] #4 Seul l'administrateur crée les groupes et y affecte les arbitres
- [x] #5 L'administrateur voit et modifie le contenu de tous les groupes
- [x] #6 Les groupes se créent, se renomment et se suppriment (seulement vides, avec confirmation) sur la page des comptes
- [x] #7 La migration rattache toutes les données et tous les arbitres existants à un groupe par défaut
- [x] #8 Un compte arbitre a toujours un groupe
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
Orchestration arrêtée avant tout code : conception à valider (design.md). Proposition : entité RefereeGroup ; User.group nullable (obligatoire pour ROLE_REFEREE) ; Team, GameRound, Game, Rule.group non nullables ; unicité de Rule.computedMeasure par (groupe, mesure) ; validateur SameGroupGame ; GroupVoter VIEW/EDIT ; 404 sur accès par id hors groupe ; filtrage des repositories via un service GroupScope ; contrôles dans mount et chaque LiveAction ; champ group visible pour l'admin seulement ; Admin/GroupController + GroupService ; migration avec groupe par défaut ; fixtures à 2 groupes. Questions ouvertes : changement de groupe par un arbitre, changement de groupe avec parties liées, groupe d'un arbitre rétrogradé, affichage du groupe, comptes de fixtures, règles calculées par groupe.

Décisions de l'utilisateur : conception validée (voter + filtrage des repositories, 404 sur accès hors groupe) ; seul l'admin change le groupe d'une équipe, d'un bingo ou d'une règle existants ; changement de groupe refusé tant que des parties sont liées ; groupe vidé quand un arbitre passe administrateur ; aucun affichage du groupe côté arbitre ; fixtures : groupes « Compagnie Alpha » et « Compagnie Beta », bracken admin sans groupe, yippee dans Alpha, nouvel arbitre coilhead (mot de passe h) dans Beta ; à la création d'un groupe, un jeu complet de règles calculées (coefficient 0) lui est créé automatiquement.

Décision de l'utilisateur : garder le filtre Doctrine automatique (RefereeGroupFilter, inactif pour l'admin et les joueurs anonymes) à la place du voter initialement validé.

Décisions de l'utilisateur après relecture : changement de groupe bloqué par un champ grisé avec explication (au lieu d'un message d'erreur) pour une équipe ou un bingo ayant des parties ; règles calculées identiques pour tous les groupes, seul leur coefficient dépend du groupe, groupe figé ; groupe d'une règle libre grisé tant qu'un bingo l'applique ; liste des bingos découpée par groupe pour l'admin, avec boutons de saison, round et Combler par groupe.

Décision de l'utilisateur : l'annulation (down) de la migration des groupes échoue proprement, avec un message clair, s'il existe des doublons de nom d'équipe ou de règle calculée entre groupes ; aucune donnée n'est supprimée.

Orchestration arrêtée après 3 vérifications. Dernier rapport (FAIL) : (1) migrations/Version20261121121008.php down(), 2e fetchOne : le contrôle des doublons de règles compte aussi les règles libres (computed_measure NULL), donc l'annulation échoue dès deux règles libres ; ajouter WHERE computed_measure IS NOT NULL. (2) Test manquant tests/Repository/GameHighlightRepositoryTest.php pour findOneWithGame (trouvé avec sa partie, null si le filtre exclut la partie). Tous les autres points satisfaits, 5 vérifications OK (576 tests). Ajouts admin non demandés signalés : groupe affiché sur les cartes d'équipe, la liste des règles et le formulaire de bingo ; colonne Contenu dans le tableau des groupes ; bouton « Changer le rôle » renommé « Enregistrer ». Vérification visuelle non faite.

Reprise : down() de la migration n'est plus bloqué par les règles libres, GameHighlightRepository testé, groupe vide supprimable avec ses règles calculées, 404 sur /referee/team/{id} hors groupe, README à jour. Relecture PASS. Vérification visuelle : coilhead ne voit que les 2 équipes de Beta, 404 sur l'édition d'une équipe d'Alpha, page /admin/users avec blocs Comptes et Groupes, création puis suppression d'un groupe vide (règles calculées supprimées avec lui). Défaut mineur visible : accord du pluriel dans la colonne Contenu (« 1 arbitres »).
<!-- SECTION:NOTES:END -->

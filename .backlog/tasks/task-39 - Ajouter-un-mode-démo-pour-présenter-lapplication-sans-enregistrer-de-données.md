---
id: TASK-39
title: Ajouter un mode démo pour présenter l'application sans enregistrer de données
status: To Do
assignee: []
created_date: 2026-10-09 23:03
updated_date: '2026-11-21T11:22:00Z'
labels:
  - preparation
  - ui
dependencies: []
priority: medium
type: feature
ordinal: 43000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Pour présenter LethalBingo (démonstration, captures, prise en main), il faut un mode démo dans lequel toutes les actions de l'application restent faisables, côté arbitre comme côté joueur : créer ou modifier des parties, équipes et bingos, démarrer et arrêter, dévoiler ou valider des cases, etc. Aucune de ces actions ne doit être enregistrée en base de données : la démo laisse les données intactes. Le visiteur doit néanmoins voir exactement ce qu'il verrait en usage réel, en particulier les messages de confirmation, les modales et les messages d'erreur (validation de formulaire, action refusée selon l'état de la partie). Reste à définir comment on entre dans ce mode (compte démo, URL dédiée, variable d'environnement) et comment les changements sont simulés le temps de la session.

**Clarifications**
- Le mode démo s'active par une variable d'environnement : toute l'instance passe en mode démo (instance dédiée).
- Simulation : chaque requête s'exécute dans une transaction de base annulée en fin de requête. Une action affiche sa confirmation et part en direct (Mercure) aux pages ouvertes, puis disparaît au rechargement suivant : c'est voulu, l'état revient toujours au jeu de démo.
- Données : un jeu de démo dédié et crédible (quelques équipes, bingos et parties, dont une en cours), dans un groupe de fixtures Doctrine « demo », chargé par une recette just dédiée sur l'instance démo.
- Connexion : la page de connexion de l'instance démo affiche les identifiants d'un compte arbitre et d'un compte administrateur du jeu de démo.
- Côté joueur : le lien joueur d'une partie démo s'ouvre normalement et reçoit les mises à jour en direct.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [ ] #1 Un mode démo est accessible et clairement signalé dans l'interface
- [ ] #2 Toutes les actions arbitre et joueur sont réalisables en mode démo
- [ ] #3 Aucune action effectuée en mode démo n'écrit en base de données
- [ ] #4 Les confirmations, modales et messages d'erreur s'affichent en mode démo comme en usage réel
- [ ] #5 Le mode démo s'active par une variable d'environnement et chaque requête s'exécute dans une transaction annulée
- [ ] #6 Un jeu de fixtures « demo » crédible se charge par une recette just dédiée
- [ ] #7 La page de connexion de l'instance démo affiche les identifiants des comptes de démo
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

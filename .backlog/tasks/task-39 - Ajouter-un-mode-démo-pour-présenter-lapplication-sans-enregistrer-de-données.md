---
id: TASK-39
title: Ajouter un mode démo pour présenter l'application sans enregistrer de données
status: Done
assignee: []
created_date: 2026-10-09 23:03
updated_date: '2026-11-21T16:43:00Z'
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
- Simulation : chaque requête s'exécute dans une transaction de base annulée en fin de requête, et c'est tout (pas de remise à zéro périodique, rien de gardé en session). Le visiteur voit confirmations, modales et messages d'erreur, mais l'effet de l'action disparaît dès la page suivante (redirection, rechargement après un événement Mercure) : c'est accepté.
- Un message indique qu'en mode démo aucune donnée n'est enregistrée.
- Données : un jeu de démo dédié et crédible (quelques équipes, bingos et parties, dont une en cours), dans un groupe de fixtures Doctrine « demo », chargé par une recette just dédiée sur l'instance démo.
- Connexion : la page de connexion de l'instance démo affiche les identifiants d'un compte arbitre et d'un compte administrateur du jeu de démo.
- Côté joueur : le lien joueur d'une partie démo s'ouvre normalement ; il ne voit pas l'effet des actions de l'arbitre, puisqu'elles sont annulées.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Un mode démo est accessible et clairement signalé dans l'interface
- [x] #2 Toutes les actions arbitre et joueur sont réalisables en mode démo
- [x] #3 Aucune action effectuée en mode démo n'écrit en base de données
- [x] #4 Les confirmations, modales et messages d'erreur s'affichent en mode démo comme en usage réel
- [x] #5 Le mode démo s'active par une variable d'environnement et chaque requête s'exécute dans une transaction annulée
- [x] #6 Un jeu de fixtures « demo » crédible se charge par une recette just dédiée
- [x] #7 La page de connexion de l'instance démo affiche les identifiants des comptes de démo
- [x] #8 Un message indique qu'en mode démo aucune donnée n'est enregistrée
<!-- AC:END -->

## Definition of Done
<!-- DOD:BEGIN -->
- [x] #1 Toute nouvelle classe de `src/Service/`, `src/Controller/` ou `src/Repository/` est accompagnée de son test
- [x] #2 Tout changement d'entité est accompagné de sa migration et des fixtures mises à jour
- [x] #3 Les docs concernées par le changement (`docs/`, `AGENTS.md`, `.claude/`) sont mises à jour
- [x] #4 `just test` passe
- [x] #5 `just sf lint:container` passe
- [x] #6 `just phpstan` passe
- [x] #7 `just cs` passe
- [x] #8 `just rector` passe
<!-- DOD:END -->

## Implementation Notes

<!-- SECTION:NOTES:BEGIN -->
Décision utilisateur : annulation de transaction seule, l'effet d'une action disparaît dès la page suivante (accepté) ; un message indique qu'aucune donnée n'est enregistrée.

État : implémentation commitée (dernier commit b7119e1). Les 3 cas restants de la relecture 3 sont corrigés (temps fort tout juste marqué, Se souvenir de moi après déconnexion des autres sessions, équipe créée depuis le formulaire de partie). Relecture PASS et vérification visuelle Playwright faite. Statut Done et cases des AC laissés à l'utilisateur.

Non commité, terminé et vérifié (5 vérifications OK, 615 tests) :
- tests/Twig/GameHistoryTest.php : test instable corrigé (actions avant lancement datées depuis startedAt).
- Lien de partie mal formé (cause d'une 500) : Game::setSlug() lève InvalidArgumentException hors de 12 lettres ou chiffres ; migration Version20261121161649 (colonne VARCHAR(12) + CHECK game_slug_format) ; tests adaptés ; docs/GAME.md à jour.

Suite de l'orchestration (orchestrate-tasks) : TASK-35 puis TASK-34, seulement sur feu vert de l'utilisateur ; TASK-32, 33 et 43 exclues. Décisions de phase 0 : format de commit du projet, vérification visuelle Playwright par l'orchestrateur après chaque PASS (défaut visuel = FAIL), jamais de push ni de changement de branche.
<!-- SECTION:NOTES:END -->

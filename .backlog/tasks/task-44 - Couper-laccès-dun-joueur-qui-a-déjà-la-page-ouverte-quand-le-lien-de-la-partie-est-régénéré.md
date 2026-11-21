---
id: TASK-44
title: >-
  Couper l'accès d'un joueur qui a déjà la page ouverte quand le lien de la
  partie est régénéré
status: Done
assignee: []
created_date: '2026-11-21T10:24:00Z'
updated_date: '2026-11-21T11:43:00Z'
labels:
  - gestion-parties
dependencies: []
priority: medium
type: bug
ordinal: 48000
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
Régénérer le lien unique d'une partie sert à exclure quelqu'un qui ne doit plus la suivre. Aujourd'hui, un joueur qui a gardé la page ouverte n'est pas exclu : au prochain rafraîchissement de la page (réveil de la machine, reconnexion réseau), il reçoit le nouveau lien et continue de suivre la partie. Les cases cachées restent masquées pour lui : ce n'est pas une fuite de contenu, c'est la révocation qui ne fonctionne pas.

**Renvois**
- TASK-6 : Ajouter un bouton permettant de régénérer le lien unique d'une partie
- TASK-31 : Permettre l'affichage des cases visibles du bingo avant le début de la partie

**Clarifications**
- Dès la régénération, une page joueur ouverte avec l'ancien lien se rafraîchit immédiatement et affiche donc la page 404 habituelle, puisque l'ancien lien n'est plus valide.
<!-- SECTION:DESCRIPTION:END -->

## Acceptance Criteria
<!-- AC:BEGIN -->
- [x] #1 Après la régénération du lien, une page joueur ouverte avec l'ancien lien ne reçoit plus aucune mise à jour de la partie (cases, timer, titre)
- [x] #2 Une page joueur ouverte avec l'ancien lien ne peut plus obtenir le nouveau lien
- [x] #3 L'arbitre connecté continue de suivre la partie normalement après la régénération
- [x] #4 Dès la régénération, une page joueur ouverte avec l'ancien lien se rafraîchit et affiche la page 404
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
Orchestration arrêtée après 3 vérifications. Dernier rapport du relecteur (FAIL, point 6 docs) : docs/GAME.md:148 dit encore que seul GameService::refreshGameFrame() publie, alors que regenerateSlug() publie gameLinkRevoked sur l'ancien topic ; docs/SECURITY.md:90 même phrase, et la section Mercure/accès joueur ne décrit pas la révocation (slug dans l'état Live signé via GameLinkHydrationExtension, 404 pour les non-arbitres, route app_referee_game_play par id). Points 1 à 5 et 7 satisfaits. Non vérifié de bout en bout : la mise à jour de data-game--game-frame-mercure-url-value au rechargement Live (simulée en Vitest). Défaut mineur : après une révocation manquée, la barre d'adresse de l'arbitre garde l'ancien slug (F5 = 404). Vérification visuelle non faite.

Reprise : docs/GAME.md et docs/SECURITY.md corrigés, relecture PASS. Vérification visuelle sur lethalbingo.localhost : la page joueur ouverte sur l'ancien lien passe en 404 dès la régénération, la page de jeu arbitre est renvoyée sur le nouveau lien et écoute le nouveau topic, aucune erreur console.
<!-- SECTION:NOTES:END -->

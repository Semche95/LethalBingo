# Mode démo

Pour présenter l'application (démonstration, captures, prise en main) sans toucher aux données : une instance dédiée tourne en mode démo, où tout est utilisable mais où rien n'est enregistré.

## Activation

- Variable d'environnement `DEMO_MODE=true` (dans `.env.local` de l'instance démo ; `false` par défaut dans `.env`). Toute l'instance passe en mode démo.
- Bandeau « Mode démo » sur toutes les pages, et identifiants des comptes de démo affichés sur la page de connexion.

## Simulation

`DemoTransactionListener` ouvre une transaction de base avant le pare-feu (la connexion elle-même est annulée) et l'annule dès que la réponse est prête (`kernel.response`, puis `kernel.terminate` en filet de sécurité). Les confirmations, les modales et les messages d'erreur (validation, action refusée selon l'état de la partie) s'affichent comme en usage réel, mais l'effet d'une action est perdu dès la page suivante (redirection, rechargement après un événement Mercure) : l'état revient toujours au jeu de démo.

Le listener d'annulation passe avant l'enregistrement du jeton de sécurité en session (`ContextListener`, priorité 0) et remet l'utilisateur connecté dans l'état de la base (`EntityManager::refresh`). Sans cela, la session garderait le mot de passe ou la version de session modifiés par la requête (changement de mot de passe, déconnexion des autres sessions) et `User::isEqualTo()` déconnecterait le visiteur à la page suivante, alors qu'en usage réel il reste connecté. La correction est générale : toute modification du compte connecté est couverte. Pour la même raison, le cookie « Se souvenir de moi » de la réponse (recréé par « Déconnecter les autres sessions », signé avec la version de session de la requête) est signé de nouveau avec l'utilisateur restauré : il reste valide. Un changement de mot de passe annulé ne touche pas le cookie existant, qui reste valide lui aussi.

Le joueur ne voit donc pas l'effet des actions de l'arbitre : Mercure ne transporte que des noms d'événements (`docs/GAME.md`) et chaque client recharge l'état depuis la base, qui n'a jamais changé. C'est le comportement voulu.

Une action qui réutilise l'identifiant de ce qu'une requête précédente a créé (annulé depuis) réussit comme en usage réel, sans jamais ouvrir un accès hors du groupe. `RolledBackEntities` dit si un identifiant n'existe plus nulle part (requête SQL directe, qui voit tous les groupes ; les identifiants viennent d'une séquence que l'annulation ne rembobine pas) ; toujours faux hors démo.

- Temps forts : la note et la suppression d'un temps fort introuvable répondent 204 s'il a été créé puis annulé. Un temps fort qui existe hors du groupe de l'arbitre reste en 404.
- Équipe créée depuis le formulaire de partie : l'enregistrement de la partie remplace son identifiant par une nouvelle équipe, créée dans la transaction annulée (`RolledBackTeamSubscriber`), pour que le formulaire se valide comme avec l'équipe réelle.

Une création (partie, bingo) redirige d'ordinaire vers la page de l'entité créée, qui n'existe plus à la requête suivante : en mode démo, `SavedEntityRedirector` redirige vers la liste à la place (une édition garde sa redirection vers la page de l'entité, qui existe toujours), où le message de confirmation s'affiche. Les autres créations (équipes, règles, comptes, groupes, manches) redirigent déjà vers une liste.

## Jeu de démo

- `just demo-fixtures` purge la base et charge le groupe de fixtures `demo-en` (`DemoFixtures`), ou `demo-fr` avec `just demo-fixtures fr` : un groupe d'arbitres « Demo Company » (« Compagnie Démo » en français), trois équipes, trois bingos de 25 cases et quatre parties dont une terminée, une en cours (chronomètre, jamais à zéro) et deux à venir. Les liens joueur sont stables (constantes `SLUG_*` de `DemoFixtures`, au format des liens générés : `Game::SLUG_PATTERN`, 12 caractères alphanumériques).
- `just fixtures` charge le groupe `default-en` (`DefaultFixture`), ou `default-fr` avec `just fixtures fr` : les deux jeux ne se chargent jamais ensemble.
- Comptes (`DemoAccounts`) : `arbitre-demo` (arbitre) et `admin-demo` (administrateur), mot de passe `demo`.
- Le bundle de fixtures n'est installé qu'en `dev` et `test` : la recette se lance dans un environnement qui l'inclut.

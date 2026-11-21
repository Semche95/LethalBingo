# Demo mode

To present the application (demonstration, screenshots, getting started) without touching the data: a dedicated instance runs in demo mode, where everything is usable but nothing is saved.

## Activation

- Environment variable `DEMO_MODE=true` (in the demo instance's `.env.local`; `false` by default in `.env`). The whole instance switches to demo mode.
- "Demo mode" banner on all pages, and the demo account credentials displayed on the login page.

## Simulation

`DemoTransactionListener` opens a database transaction before the firewall (the login itself is rolled back) and rolls it back as soon as the response is ready (`kernel.response`, then `kernel.terminate` as a safety net). Confirmations, modals and error messages (validation, action refused depending on the game state) are displayed as in real use, but the effect of an action is lost as of the next page (redirect, reload after a Mercure event): the state always goes back to the demo data set.

The rollback listener runs before the security token is saved in the session (`ContextListener`, priority 0) and puts the logged-in user back in the database state (`EntityManager::refresh`). Without this, the session would keep the password or the session version modified by the request (password change, logout of the other sessions) and `User::isEqualTo()` would log the visitor out on the next page, whereas in real use they stay logged in. The fix is general: any modification of the logged-in account is covered. For the same reason, the response's "Remember me" cookie (recreated by "Log out other sessions", signed with the session version of the request) is signed again with the restored user: it stays valid. A rolled back password change does not touch the existing cookie, which also stays valid.

The player therefore does not see the effect of the referee's actions: Mercure only carries event names (`docs/GAME.md`) and each client reloads the state from the database, which never changed. This is the intended behavior.

An action that reuses the id of something a previous request created (since rolled back) succeeds as in real use, without ever opening access outside the group. `RolledBackEntities` tells whether an id no longer exists anywhere (direct SQL query, which sees all groups; ids come from a sequence that the rollback does not rewind); always false outside demo.

- Highlights: the note and the deletion of a highlight that cannot be found answer 204 if it was created then rolled back. A highlight that exists outside the referee's group stays a 404.
- Team created from the game form: saving the game replaces its id with a new team, created in the rolled back transaction (`RolledBackTeamSubscriber`), so the form validates as with the real team.

A creation (game, bingo) usually redirects to the page of the created entity, which no longer exists on the next request: in demo mode, `SavedEntityRedirector` redirects to the list instead (an edit keeps its redirect to the entity page, which still exists), where the confirmation message is displayed. The other creations (teams, rules, accounts, groups, rounds) already redirect to a list.

## Demo data set

- `just demo-fixtures` purges the database and loads the `demo-en` fixture group (`DemoFixtures`), or `demo-fr` with `just demo-fixtures fr`: a "Demo Company" referee group ("Compagnie Démo" in French), three teams, three 25-square bingos and four games, one of them finished, one in progress (stopwatch, never at zero) and two upcoming. The player links are stable (`SLUG_*` constants of `DemoFixtures`, in the format of generated links: `Game::SLUG_PATTERN`, 12 alphanumeric characters).
- `just fixtures` loads the `default-en` group (`DefaultFixture`), or `default-fr` with `just fixtures fr`: the two data sets are never loaded together.
- Accounts (`DemoAccounts`): `arbitre-demo` (referee) and `admin-demo` (administrator), password `demo`.
- The fixtures bundle is only installed in `dev` and `test`: the command runs in an environment that includes it.

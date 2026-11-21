# AGENTS.md: LethalBingo project rules

## Token economy

- **Sub-agent only if it saves context**: wide exploration (many files or folders), bulky output of which only the conclusion matters (logs, audit), independent tasks to run in parallel. Not for a targeted change on known files.
- Minimal sub-agent context: goal, files concerned, completion criteria, and only the rules of this file useful to the task. Never the conversation history.
- Search before reading (`grep -n`, `find`), then read only the useful portion (`offset`/`limit`) rather than the whole file.
- Do not reread a file you just edited or re-verify an already established fact.
- Filter command output (`tail`, `grep`, `-q`, `--plain`): keep only what helps decide.
- Group checks into one command and show only their end.
- Run independent tool calls in parallel.
- `Edit` for a partial change, `Write` only to create or rewrite entirely.
- Short answers: the result and what remains to do, without repeating the diff or the known context.

## Commands

```bash
just dev / just up            # Docker + Vite / Docker only
just fixtures [fr]            # full reload of the dev database (group default-en, or default-fr)
just demo-fixtures [fr]       # demo data set (group demo-en, or demo-fr), for the DEMO_MODE=true instance
just test                     # PHPUnit (Docker)
just sf lint:container
just phpstan
just cs                       # PHP-CS-Fixer dry-run
just rector                   # Rector dry-run (rector-fix to apply)
```

- The 5 checks (`test`, `lint:container`, `phpstan`, `cs`, `rector`) pass before every commit.
- CI failure: before declaring it fixed, clear the test cache (`docker compose exec -T php rm -rf var/cache/test`) then rerun `just test`, as on GitHub. Tests call no external service.
- The agent may run `just up`, `just dev` and `just fixtures`. Before `just dev`, check it is not already running: `docker compose ps` and `curl -s -o /dev/null -w "%{http_code}" http://localhost:5173/build/@vite/client` (a `vite` process is not enough).
- **Never build assets** (`pnpm run build`, `just build-assets`, `vite build`) unless explicitly asked or to check a production build: Vite's HMR handles frontend changes.

## Documentation

- Any code change updates, in the same commit, the docs it concerns (`docs/`, `AGENTS.md`, `.claude/`): a doc never describes a behavior that no longer exists.
- README screenshots live in `docs/screenshots/`: always taken on the English demo set (`just demo-fixtures`), interface in English, dark theme.

## Rules by topic

Before modifying a file, read the rule(s) in `.claude/rules/` that cover its path:

| Rule | Paths |
|---|---|
| `.claude/rules/design.md` (DRY, SRP, design validated before the code) | all |
| `.claude/rules/php.md` | `src/`, `tests/`, `config/`, `migrations/` |
| `.claude/rules/symfony.md` | `src/`, `tests/`, `config/`, `composer.json` |
| `.claude/rules/database.md` | `src/Entity/`, `src/Repository/`, `src/DataFixtures/`, `migrations/` |
| `.claude/rules/tests.md` | `tests/`, `src/Service/`, `src/Controller/`, `src/Repository/` |
| `.claude/rules/twig.md` | `templates/`, `src/Twig/`, `src/Form/` |
| `.claude/rules/ui-ux.md` | `templates/`, `assets/` |
| `.claude/rules/frontend.md` | `assets/`, `vite.config.ts`, `vitest.config.ts`, `package.json` |

## Structure

```
src/Controller/ (Referee/ = referee area, Admin/ = administrator area), DataFixtures/, Dto/, Entity/, Form/,
    Repository/, Doctrine/ (group filter), EventListener/, LiveComponent/ (Live hydration extensions), Service/, Twig/Components/ (Live Components), Validator/
templates/components/, layouts/ (base, main, referee), referee/, admin/, game/, security/
assets/controllers/ (component/ = UX), styles/ (imported by app.css), icons/, sounds/
```

## Git

- Everything on `main`. Exceptional branch: rebase then `git merge --ff-only`, never a merge commit; `.backlog/` stays on `main`.
- Single-line message `feat(scope): …` or `chore(scope): …`, no body or trailer (`Co-Authored-By` forbidden).
- Scopes: `game`, `bingo`, `referee`, `timer`, `datatable`, `template`, `env`, `config`, `migrations`.

## Backlog.md

- General rules in the global skill `backlog-tasks`; below, only the project's specifics.
- CLI: `pnpm exec backlog …` (version pinned in `package.json`), never the global `backlog`, `pnpm dlx` or `npx`.
- `.backlog/` is versioned, on `main` only (`check_active_branches: false`): its changes are committed with the task's code.
- Statuses: to do = `To Do`, in progress = `In Progress`, done = `Done`. No "to verify" status: a task waiting for a manual check stays `In Progress`, with what remains to be verified.
- Definition of Done (`config.yml`): test for any new `src/Service/`, `src/Controller/` or `src/Repository/` class, migration and fixtures for any entity change, update of the docs concerned, then `just test`, `just sf lint:container`, `just phpstan`, `just cs`, `just rector`.
- Visual check on https://lethalbingo.localhost mandatory before finishing a task whose change is visible in the interface.
- Task language: English.
- Common labels: `timer`, `gestion-parties`, `dashboard-arbitre`, `ui`, `regles-scoring`, `historique`, `contenu`, `rounds`, `preparation`, `comptes`, `traduction`.
- Existing cross-cutting document: scoring rules scale (doc-1).

## Domain

- Referees are split into groups (`RefereeGroup`): a referee has a single group, the administrator none. Teams, bingos, games and scoring rules belong to a group; the Doctrine filter `RefereeGroupFilter` hides from a referee everything outside their group (404 by id). Only the administrator manages groups (accounts page, deletable only when empty). Every DQL query goes through this filter: never disable it for a referee.
- Only referees and administrators have an account (`User`). Players have none: they are `TeamMember`s who follow their game through its unique link.
- No account username is ever displayed to players: nothing visible on the player side depends on the `username`.
- Time reaching zero never ends the game: stopping reveals all squares to the players, only the referee decides it. At zero, the game stays in progress and the referee can still add time back.
- At zero, the countdown stops: the remaining time is never negative, and the time spent at zero is neither game time nor a pause. Highlights are dated from the start, pauses and time spent at zero included. Details in `docs/TIMER.md`, section 3.

## Demo mode

- `DEMO_MODE=true` (dedicated instance): every request runs in a rolled back transaction (`DemoTransactionListener`), nothing is ever saved. Banner on all pages, demo credentials on the login page. Details in `docs/DEMO.md`.
- The fixtures of the usual data set extend `DefaultFixture` (groups `default-en` and `default-fr`), those of the demo are in `DemoFixtures` (groups `demo-en` and `demo-fr`): the two data sets are never loaded together. The language of the texts follows the requested group (`FixtureLanguageListener`, texts in `FixtureTexts`).

## Languages

- Enabled languages: `en` (default) and `fr`, texts in `translations/<domain>.<locale>.yaml`; a test checks that `en` and `fr` have exactly the same keys for each domain.
- Request locale (`LocaleListener`): `locale` cookie if valid, else best match of `Accept-Language`, else `en`.
- The `LocaleSwitcher` component (headers of all layouts and the game page, players included) posts to `LocaleController` (`POST /locale/{locale}`, CSRF), which sets the cookie for one year and goes back to the originating page.

## Security and errors

- Mercure tokens in `.env.local` (never committed), Docker secrets in `compose.prod.yaml`.
- CSRF on all mutations (double-submit cookie on the Stimulus side).
- Roles: ADMIN > REFEREE > USER (`security.yaml`). See `docs/SECURITY.md`.
- Error pages in `templates/bundles/TwigBundle/Exception/`, no error detail in prod.

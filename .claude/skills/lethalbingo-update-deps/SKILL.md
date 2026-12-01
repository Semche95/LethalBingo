---
name: lethalbingo-update-deps
description: Updates all Composer and pnpm dependencies of LethalBingo, majors included, verifies and commits. Use when the user asks to update the dependencies or to fix a security alert.
---

# Dependency update

Direct request: no Backlog.md task.

## Composer (in the container, `vendor/` belongs to root)

1. `docker compose exec -T php composer outdated --direct` then `composer outdated` for the transitive ones.
2. Minors: `docker compose exec -T php composer update -W`.
3. The Symfony release (8.1 -> 8.2) only changes on explicit request: the constraint of `ruudk/symfony-pinned` in `composer.json` (it pins every component, Dependabot included), then `composer update ruudk/symfony-pinned 'symfony/*' -W`.
4. Majors blocked by a constraint (`^0.6`, `^4`…): widen the constraint in `composer.json`, `composer update <package> -W`, read the changelog (UPGRADE.md in `vendor/`) and adapt the code.
5. Recipes: `docker compose exec -T php composer recipes`; apply updates through `composer recipes:update <package>`, never hand-written config.
6. `docker compose exec -T php composer audit`.

## pnpm (on the host)

1. `pnpm outdated`.
2. `pnpm update --latest`; `backlog.md` stays pinned without `^` (put the exact version in `package.json`).
3. `pnpm audit`.
4. The `file:vendor/...` packages (Symfony UX) follow Composer: nothing to do.
5. No asset build.

## Verify and commit

1. Skill `lethalbingo-checks`; a Rector rule that disappeared or was renamed is removed from `rector.php`.
2. Visual check on https://lethalbingo.localhost (console without errors) if the frontend moved.
3. Commit only if the user asked for it: files added one by one (`composer.json`, `composer.lock`, `config/reference.php`, `symfony.lock`, `package.json`, `pnpm-lock.yaml`, `rector.php`…), generic one-line message, without a package list (`chore(config): update composer and pnpm dependencies`, or only the ecosystem touched; a specific reason such as a security alert may be briefly cited), without trailer. Never push.

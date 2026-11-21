---
name: lethalbingo-entity-change
description: Chains what a Doctrine entity change requires in LethalBingo (migration, fixtures, database reload, tests). Use as soon as a file in src/Entity/ is created or modified.
---

# Entity change

1. Entity through ORM attributes; new entity: `just sf make:entity <Name> --no-interaction` then complete by hand.
2. Migration: `just sf doctrine:migrations:diff`, reread the generated file in `migrations/`, then `just migrate`.
3. Fixtures: update `src/DataFixtures/` to cover the new field or entity, then `just fixtures`.
4. Repository: DQL only, raw results; new class = test in `tests/Repository/`.
5. `just sf doctrine:schema:validate`, then skill `lethalbingo-checks`.

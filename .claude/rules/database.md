---
paths:
  - "src/Entity/**"
  - "src/Repository/**"
  - "src/DataFixtures/**"
  - "migrations/**"
---

# Database

- Doctrine ORM, PostgreSQL 18, migrations in `migrations/`.
- After every Entity change: `just sf doctrine:migrations:diff`, then update `src/DataFixtures/`.

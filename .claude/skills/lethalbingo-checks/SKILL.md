---
name: lethalbingo-checks
description: Runs the LethalBingo checks like the GitHub CI (PHPUnit, lint:container, PHPStan, PHP-CS-Fixer, Rector, Vitest) and summarizes the result. Use before every commit, to finish a task or when the CI fails.
---

# LethalBingo checks

1. Containers started: `docker compose ps`; otherwise `just up`.
2. Clear the test cache as on GitHub: `docker compose exec -T php rm -rf var/cache/test`.
3. Run in a single command, keeping only the end of each output:

```bash
(just test 2>&1 | tail -4); echo "=== lint"; (just sf lint:container 2>&1 | tail -2); \
echo "=== phpstan"; (just phpstan 2>&1 | tail -3); echo "=== cs"; (just cs 2>&1 | tail -3); \
echo "=== rector"; (just rector 2>&1 | tail -3); echo "=== vitest"; (pnpm test 2>&1 | tail -4)
```

4. Failure: rerun only the failing tool with its full output, fix, then rerun all 6.
   - Style: `just cs-fix`; Rector: `just rector-fix`, then reread the diff (a rule contrary to the project style is disabled in `rector.php` with a comment).
5. Report: one word per tool (OK / failure + cause).

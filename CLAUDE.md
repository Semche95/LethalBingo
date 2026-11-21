@AGENTS.md

# Claude Code

- Rules by topic in `.claude/rules/` (PHP, Symfony, Twig, frontend, UI/UX, tests, database), loaded according to the files touched; `design.md` (DRY, SRP, design) always loaded.
- Skills: `lethalbingo-checks` (checks before commit), `lethalbingo-update-deps`, `lethalbingo-entity-change`; tasks through the global skill `backlog-tasks`.
- Sub-agents: `code-reviewer` (diff review), `security-auditor` (security audit).
- Hooks: `validate-bash.sh` blocks push, merge without `--ff-only`, the `Co-Authored-By` trailer, asset builds, `backlog` outside `pnpm exec` and reading secrets; `php-cs-fix.sh` applies PHP-CS-Fixer to every PHP file written.
- Visual check with the Playwright MCP on https://lethalbingo.localhost.

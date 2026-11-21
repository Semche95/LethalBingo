#!/usr/bin/env bash
# Blocks dangerous commands and those the project rules forbid.
cmd=$(jq -r '.tool_input.command // empty')
[ -n "$cmd" ] || exit 0

deny() {
  echo "Command refused: $1" >&2
  exit 2
}

# Irreversible destruction
echo "$cmd" | grep -qE 'rm[[:space:]]+(-[a-zA-Z]*[rf][a-zA-Z]*[[:space:]]+)+(/|~|\$HOME|\.|\*)([[:space:]]|$)' && deny "recursive deletion of the root, the home or the project."
echo "$cmd" | grep -qE 'docker[[:space:]]+compose[[:space:]].*down.*(-v|--volumes)' && deny "deletes the dev database volume."
echo "$cmd" | grep -qE 'doctrine:(database|schema):drop' && deny "database deletion; use just fixtures to reload it."
echo "$cmd" | grep -qE 'git[[:space:]]+(reset[[:space:]]+--hard|clean[[:space:]]+-[a-zA-Z]*f|checkout[[:space:]]+--[[:space:]]|restore[[:space:]]+[^-])' && deny "overwrites uncommitted changes; ask the user."

# Git: never a push, a merge commit or a trailer
echo "$cmd" | grep -qE 'git[[:space:]]+push' && deny "never run git push, the user pushes."
echo "$cmd" | grep -qE 'git[[:space:]]+merge([[:space:]]|$)' && ! echo "$cmd" | grep -q -- '--ff-only' && deny "merge only with --ff-only after a rebase."
echo "$cmd" | grep -qE 'git[[:space:]]+commit' && echo "$cmd" | grep -qiE 'co-authored-by' && deny "no Co-Authored-By trailer in commits."

# Asset builds (Vite's HMR is enough)
echo "$cmd" | grep -qE '(pnpm|npm)[[:space:]]+(run[[:space:]]+)?build|just[[:space:]]+build-assets|vite[[:space:]]+build' && deny "no asset build without an explicit request (the user can run it with ! in the prompt)."

# Backlog.md: only through pnpm exec
echo "$cmd" | grep -qE '(npx|pnpm[[:space:]]+dlx)[[:space:]]+backlog|(^|[;&|][[:space:]]*)backlog[[:space:]]' && deny "Backlog.md only through pnpm exec backlog."

# Secrets
echo "$cmd" | grep -qE '(^|[;&|(][[:space:]]*)(cat|less|more|head|tail|bat|sed|awk|grep|rg|source|\.|cp|mv|scp|base64|xxd|od|strings|curl)[[:space:]][^;&|]*(\.env\.local|\.env\.[a-z]+\.local|prod\.decrypt\.private|cert-key\.pem)' && deny "access to a secrets file."

exit 0

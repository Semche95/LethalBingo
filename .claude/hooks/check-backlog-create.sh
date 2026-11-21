#!/usr/bin/env bash
# Blocks any Backlog.md task creation without a type or a label.
cmd=$(jq -r '.tool_input.command // empty')
echo "$cmd" | grep -qE 'backlog[[:space:]]+task[[:space:]]+create' || exit 0

missing=()
echo "$cmd" | grep -qE '(^|[[:space:]])--type([[:space:]]|=)' || missing+=('--type <bug|feature|enhancement|task|chore|docs|spike>')
echo "$cmd" | grep -qE '(^|[[:space:]])(-l|--labels?)([[:space:]]|=)' || missing+=('-l <labels>')

if [ ${#missing[@]} -gt 0 ]; then
  echo "Task creation refused: missing option(s) ${missing[*]}. Every new task gets a type and at least one label (skill backlog-tasks)." >&2
  exit 2
fi
exit 0

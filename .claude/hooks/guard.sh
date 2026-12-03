#!/usr/bin/env bash
# PreToolUse guard for Claude Code (registered in .claude/settings.json).
# Technical backstop for AGENTS.md "Prohibited" / "Ask a human first". It is a speed bump against
# mistakes, not a sandbox: a determined process can still evade pattern matching (see security-policy.md).
# Reads the hook JSON on stdin; prints a permission decision JSON (deny|ask) or nothing (= normal flow).
# Dependencies: bash, jq, sed, grep. Fails open if jq is missing (verify-ai.sh checks jq).
# Regression tests: scripts/test-guard-hook.sh — add a case for every change.
set -u
command -v jq >/dev/null 2>&1 || exit 0
input="$(cat)"
tool="$(jq -r '.tool_name // empty' <<<"$input")"

decide() { # $1=deny|ask $2=reason
  jq -cn --arg d "$1" --arg r "$2" \
    '{hookSpecificOutput:{hookEventName:"PreToolUse",permissionDecision:$d,permissionDecisionReason:$r}}'
  exit 0
}

# Files that define gates, permissions or project rules: changing them needs a human.
P='(\.claude/(settings(\.local)?\.json|hooks/)|\.codex/|\.github/(workflows/|CODEOWNERS)|\.gitleaks-baseline\.json|\.mcp\.json|phpunit\.xml|scripts/(verify|verify-ai|test-guard-hook)\.sh|\.specify/memory/constitution\.md|AGENTS\.md|CLAUDE\.md|database/migrations/)'
PROTECTED="(^|[^A-Za-z0-9_.-])${P}"

# .env references other than .env.example (raw command, quotes included)
mentions_dotenv() {
  grep -oE '(^|[^A-Za-z0-9_.-])\.env(\.[A-Za-z0-9_-]+)?([^A-Za-z0-9_.-]|$)' <<<"$1" \
    | grep -vE '\.env\.example' | grep -q .
}

case "$tool" in
  Bash)
    raw="$(jq -r '.tool_input.command // empty' <<<"$input")"
    # Drop quoted strings (commit messages, grep patterns) to avoid false positives, then
    # normalise git global options: `git -C dir -c k=v --no-pager push` -> `git push`.
    cmd="$(sed -E "s/'[^']*'//g; s/\"[^\"]*\"//g" <<<"$raw" \
      | sed -E 's/git([[:space:]]+(-C|-c)[[:space:]]+[^[:space:]]+|[[:space:]]+--[a-z-]+(=[^[:space:]]+)?)+[[:space:]]+/git /g')"
    S='[[:space:]]'; E='([[:space:];&|]|$)'

    # --- hard denies -----------------------------------------------------------------------
    if grep -Eq "git${S}+push${S}" <<<"$cmd" && grep -Eq "git${S}+push[^;&|]*${S}(-[a-zA-Z]*f[a-zA-Z]*|--force[a-z-]*|--mirror|--delete|-d|\+[^[:space:]]+|:[^[:space:]]+)${E}" <<<"$cmd"; then
      decide deny "Force/mirror/delete push is prohibited (AGENTS.md §17). Ask the human."
    fi
    if grep -Eq -- "--no-verify|core\.hooksPath|git${S}+commit[^;&|]*${S}-[a-zA-Z]*n[a-zA-Z]*${E}" <<<"$cmd"; then
      decide deny "Bypassing git hooks is prohibited."
    fi
    grep -Eq "artisan${S}+(migrate:(fresh|reset|refresh|rollback)|db:wipe)" <<<"$cmd" \
      && decide deny "Destructive migration commands need explicit human approval; let the human run them."
    if mentions_dotenv "$raw" || grep -Eq "(^|[;&|]${S}*)(printenv|env${S}*($|[|;&])|export${S}+-p|set${S}*($|[|;&]))" <<<"$cmd"; then
      decide deny "Reading/copying .env or dumping the environment may expose secrets (use .env.example)."
    fi
    if grep -Eq "(^|[;&|[:space:]])rm${S}" <<<"$cmd" \
       && grep -Eq "rm${S}[^;&|]*(-[a-zA-Z]*[rR][a-zA-Z]*|--recursive)" <<<"$cmd" \
       && grep -Eq "rm${S}[^;&|]*${S}(/|/\*|~|~/|~/\*|\.|\./|\./\*|\.\.|\.\./|\*|\\\$HOME/?)${E}" <<<"$cmd"; then
      decide deny "Recursive delete of root/home/project/parent directory is prohibited."
    fi

    # --- human confirmation ----------------------------------------------------------------
    if grep -Eq "(sed${S}+-i|tee${S}|mv${S}|cp${S}|rm${S}|chmod${S}|truncate${S}|ln${S})[^;&|]*[^A-Za-z0-9_.-]${P}" <<<" $raw" \
       || grep -Eq ">>?${S}*[\"']?([^[:space:]]*/)?${P}" <<<"$raw"; then
      decide ask "Shell write to a protected file (gates, permissions, rules, migrations): human confirmation required."
    fi
    if grep -Eq "git${S}+(push|reset${S}+--hard|clean${S}|checkout${S}+(--${S}+)?\.${E}|checkout${S}+--${S}|stash${S}+(drop|clear))" <<<"$cmd" \
       || { grep -Eq "git${S}+restore${S}" <<<"$cmd" && ! grep -Eq "git${S}+restore${S}+--staged${S}+[^-]" <<<"$cmd"; } \
       || grep -Eq "gh${S}+(pr${S}+merge|release|repo${S}+(edit|delete)|secret|variable)|gh${S}+api${S}.*-X${S}*(POST|PUT|PATCH|DELETE)|docker${S}+compose${S}+down[^;&|]*${S}-v" <<<"$cmd"; then
      decide ask "Outward-facing or work-discarding command: needs human confirmation."
    fi
    ;;
  Edit|Write|MultiEdit|NotebookEdit)
    path="$(jq -r '.tool_input.file_path // .tool_input.notebook_path // empty' <<<"$input")"
    text="$(jq -r '[.tool_input.new_string, .tool_input.content, (.tool_input.edits // [] | map(.new_string) | join("\n"))] | map(select(.)) | join("\n")' <<<"$input")"
    base="${path##*/}"
    if [[ "$base" == ".env" || ( "$base" == .env.* && "$base" != ".env.example" ) ]]; then
      decide deny "Editing .env files is prohibited; edit .env.example instead."
    fi
    if [[ "$path" == */tests/* || "$path" == */e2e/tests/* ]] && grep -Eq 'markTestSkipped|markTestIncomplete|@group[[:space:]]+(skip|disabled)|assertTrue\(true\)|test\.skip|test\.fixme|\.only\(' <<<"$text"; then
      decide ask "Skipping/neutralising a test needs human approval (AGENTS.md §10)."
    fi
    grep -Eq "$PROTECTED" <<<"$path" \
      && decide ask "Change to a quality gate, agent permission, project rule or migration: human confirmation required."
    ;;
esac
exit 0

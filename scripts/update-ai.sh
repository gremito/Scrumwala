#!/usr/bin/env bash
# Deliberate updates of agent tooling. Every update ends with `git diff --stat` so the change is reviewable.
# Rollback = discard/revert that diff (git restore / git revert) and re-run scripts/setup-ai.sh.
# Usage:
#   scripts/update-ai.sh check                  # show upstream latest releases, change nothing
#   scripts/update-ai.sh speckit <vX.Y.Z>       # upgrade Spec Kit integrations, then set SPECKIT_REF in ai-pins.sh
#   scripts/update-ai.sh skills                 # reinstall agent-skills at AGENT_SKILLS_REF (edit ai-pins.sh first)
#   scripts/update-ai.sh superpowers            # claude plugin update
set -euo pipefail
cd "$(dirname "$0")/.."
source scripts/ai-pins.sh
export DISABLE_TELEMETRY=1 DO_NOT_TRACK=1
case "${1:-}" in
  check)
    for r in github/spec-kit addyosmani/agent-skills obra/superpowers microsoft/playwright-mcp microsoft/playwright \
             gitleaks/gitleaks semgrep/semgrep aquasecurity/trivy rhysd/actionlint; do
      printf '%-28s %s\n' "$r" "$(gh release view -R "$r" --json tagName -q .tagName 2>/dev/null || echo '?')"
    done
    echo; grep -v '^#' scripts/ai-pins.sh
    exit 0 ;;
  speckit)
    ref="${2:?tag required, e.g. v1.4.8}"
    for i in claude codex; do
      uvx --from "git+https://github.com/github/spec-kit.git@${ref}" specify integration upgrade "$i" --integration-options="--events false"
    done
    echo "Set SPECKIT_REF=${ref} in scripts/ai-pins.sh; confirm .specify/memory/constitution.md was preserved." ;;
  skills)
    args=(); for s in $AGENT_SKILLS; do args+=(-s "$s"); done
    npx -y "$SKILLS_CLI" add "https://github.com/addyosmani/agent-skills/tree/${AGENT_SKILLS_REF}" "${args[@]}" -a claude-code -a codex -y -q ;;
  superpowers)
    claude plugin update "$SUPERPOWERS_PLUGIN" ;;
  *) sed -n 2,8p "$0"; exit 2 ;;
esac
git status --short; git diff --stat
echo "Review the diff (it is code agents will run), then: scripts/verify-ai.sh"

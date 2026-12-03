#!/usr/bin/env bash
# Removes the agent-tooling layer. Keeps app code, Docker env, tests, CI, docs and specs/.
# Leaves the result uncommitted so it can be reviewed or undone with git.
# Usage: scripts/uninstall-ai.sh --yes
set -euo pipefail
cd "$(dirname "$0")/.."
source scripts/ai-pins.sh
if [[ "${1:-}" != "--yes" ]]; then
  echo "Removes: Superpowers (project scope), agent-skills, Spec Kit integrations + .specify/ (except memory/), .mcp.json, .codex/, skills-lock.json."
  echo "Re-run with --yes to proceed."; exit 2
fi
export DISABLE_TELEMETRY=1 DO_NOT_TRACK=1
if command -v claude >/dev/null 2>&1; then claude plugin uninstall "$SUPERPOWERS_PLUGIN" --scope project || true; fi
for s in $AGENT_SKILLS; do npx -y "$SKILLS_CLI" remove "$s" -y >/dev/null 2>&1 || true; done
for i in codex claude; do
  uvx --from "git+https://github.com/github/spec-kit.git@${SPECKIT_REF}" specify integration uninstall "$i" || true
done
# keep .specify/memory/ (owner-reviewed constitution, referenced by AGENTS.md)
find .specify -mindepth 1 -maxdepth 1 ! -name memory -exec rm -rf {} +
rm -rf .mcp.json .codex skills-lock.json
echo "Removed. Kept (delete manually if wanted): AGENTS.md, CLAUDE.md, .claude/settings.json, .claude/hooks/, docs/ai/."
git status --short

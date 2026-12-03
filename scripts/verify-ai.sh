#!/usr/bin/env bash
# Verifies the AI environment wiring (not the app — use scripts/verify.sh for that).
set -uo pipefail
cd "$(dirname "$0")/.."
source scripts/ai-pins.sh
export DISABLE_TELEMETRY=1 DO_NOT_TRACK=1
ok=0; fail=0; warn=0
pass() { echo "PASS  $*"; ok=$((ok+1)); }
bad()  { echo "FAIL  $*"; fail=$((fail+1)); }
note() { echo "WARN  $*"; warn=$((warn+1)); }
chk()  { local d="$1"; shift; if "$@" >/dev/null 2>&1; then pass "$d"; else bad "$d"; fi; }

for t in git docker jq node; do chk "tool: $t" command -v "$t"; done

# Rules
chk "AGENTS.md exists" test -s AGENTS.md
size=$(wc -c < AGENTS.md | tr -d ' '); lines=$(wc -l < AGENTS.md | tr -d ' ')
if (( size < 32768 )); then pass "AGENTS.md ${size}B / ${lines} lines (< Codex 32 KiB project_doc limit)"; else bad "AGENTS.md too large (${size}B)"; fi
chk "CLAUDE.md imports AGENTS.md" grep -qx '@AGENTS.md' CLAUDE.md
missing=$(grep -oE '`(docs|\.specify|scripts|e2e|tests|\.github|\.claude|\.codex|docker)/[^` ]*`|`(DESIGN|SECURITY|README)\.md`' AGENTS.md \
  | tr -d '`' | sed 's/#.*//' | grep -v -e '\*' -e '…' | sort -u | while read -r p; do [[ -e "$p" ]] || echo "$p"; done)
if [[ -z "$missing" ]]; then pass "all paths referenced in AGENTS.md exist"; else bad "missing paths referenced in AGENTS.md: $missing"; fi

# Claude Code
chk ".claude/settings.json valid JSON" jq -e . .claude/settings.json
chk "guard hook registered" jq -e '.hooks.PreToolUse[].hooks[] | select(.command | test("guard.sh"))' .claude/settings.json
chk "guard hook regression tests" scripts/test-guard-hook.sh

# MCP
chk ".mcp.json valid JSON" jq -e . .mcp.json
m1=$(jq -r '.mcpServers.playwright.args[1]' .mcp.json); m2=$(grep -oE '@playwright/mcp@[0-9.]+' .codex/config.toml)
if [[ "$m1" == "$PLAYWRIGHT_MCP" && "$m2" == "$PLAYWRIGHT_MCP" ]]; then pass "Playwright MCP pinned to $PLAYWRIGHT_MCP (Claude + Codex)"; else bad "MCP pins differ: $m1 / $m2"; fi

# Spec Kit
if [[ "v$(jq -r .speckit_version .specify/init-options.json)" == "$SPECKIT_REF" ]]; then pass "Spec Kit $SPECKIT_REF"; else bad "Spec Kit version mismatch"; fi
if jq -e '.installed_integrations | (index("claude") != null) and (index("codex") != null)' .specify/integration.json >/dev/null; then pass "Spec Kit integrations: claude + codex"; else bad "Spec Kit integrations"; fi
n_claude=$(ls -d .claude/skills/speckit-* 2>/dev/null | wc -l | tr -d ' '); n_codex=$(ls -d .agents/skills/speckit-* 2>/dev/null | wc -l | tr -d ' ')
if (( n_claude == n_codex && n_claude > 0 )); then pass "Spec Kit skills for both agents ($n_claude each)"; else bad "Spec Kit skills mismatch ($n_claude/$n_codex)"; fi
if ! jq -e '.hooks' .claude/settings.json | grep -qi speckit; then pass "no Spec Kit event hooks (disabled by design)"; else note "Spec Kit hooks present"; fi

# Agent skills
for s in $AGENT_SKILLS; do
  if [[ -f ".agents/skills/$s/SKILL.md" && -L ".claude/skills/$s" ]]; then pass "skill $s (canonical + symlink)"; else bad "skill $s"; fi
done
if jq -e --arg r "$AGENT_SKILLS_REF" '[.skills[] | .ref == $r] | all' skills-lock.json >/dev/null; then pass "skills-lock.json pinned to $AGENT_SKILLS_REF"; else bad "skills-lock ref"; fi

# Agents present on this machine
if command -v claude >/dev/null 2>&1; then
  if claude plugin list 2>/dev/null | grep -A3 "$SUPERPOWERS_PLUGIN" | grep -q enabled; then pass "Superpowers enabled (Claude Code)"; else note "Superpowers not installed — run scripts/setup-ai.sh"; fi
  if claude mcp get playwright >/dev/null 2>&1; then pass "Claude Code sees MCP server 'playwright'"; else note "Claude MCP 'playwright' not visible"; fi
else note "claude CLI not found"; fi
if command -v codex >/dev/null 2>&1; then pass "codex CLI present ($(codex --version 2>/dev/null | awk '{print $2}'))"; else note "codex CLI not found"; fi

# Infra config
chk "compose config valid" docker compose config -q
chk "renovate.json valid JSON" jq -e . renovate.json

echo; echo "summary: $ok pass, $warn warn, $fail fail"
(( fail == 0 ))

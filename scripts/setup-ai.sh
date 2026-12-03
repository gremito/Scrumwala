#!/usr/bin/env bash
# Idempotent setup of the dev + AI environment on a new machine.
# Usage: scripts/setup-ai.sh [--e2e]     (--e2e also installs Playwright + Chromium)
# Project-scoped only. Written outside the repo: tool caches only (Docker images, npm/uv caches,
# Claude plugin cache, Playwright browsers).
set -euo pipefail
cd "$(dirname "$0")/.."
source scripts/ai-pins.sh
export DISABLE_TELEMETRY=1 DO_NOT_TRACK=1 SUPERPOWERS_DISABLE_TELEMETRY=1
E2E=0; [[ "${1:-}" == "--e2e" ]] && E2E=1

need() { command -v "$1" >/dev/null 2>&1 || { echo "Missing required tool: $1 ($2)"; exit 1; }; }
need git "https://git-scm.com"; need docker "Docker Desktop / Engine with compose v2"; need jq "brew install jq"
need node "Node >= 22.20 for the skills CLI and Playwright"

echo "==> .env"
if [[ ! -f .env ]]; then
  cp .env.example .env
  sed -i.bak 's/^DB_DATABASE=.*/DB_DATABASE=scrumwala/;s/^DB_USERNAME=.*/DB_USERNAME=scrumwala/;s/^DB_PASSWORD=.*/DB_PASSWORD=scrumwala/' .env && rm -f .env.bak
  echo "   created from .env.example (local docker DB credentials)"
else
  echo "   exists — left untouched"
fi

echo "==> Docker image + PHP dependencies"
docker compose build -q
docker compose run --rm -T app composer install --no-interaction --no-scripts --prefer-dist -q
if grep -q '^APP_KEY=randomString$' .env; then docker compose run --rm -T app php artisan key:generate; fi

echo "==> Agent skills (committed files vs skills-lock.json)"
if npx -y "$SKILLS_CLI" install --frozen-lockfile -y -q -a claude-code -a codex >/dev/null 2>&1; then
  echo "   skills match skills-lock.json"
else
  echo "   WARN: skills restore/verify failed — run: npx -y $SKILLS_CLI install --frozen-lockfile"
fi

echo "==> Claude Code plugin (project scope)"
if command -v claude >/dev/null 2>&1; then
  if claude plugin list 2>/dev/null | grep -q "$SUPERPOWERS_PLUGIN"; then echo "   $SUPERPOWERS_PLUGIN already installed"
  else claude plugin install "$SUPERPOWERS_PLUGIN" --scope project; fi
else
  echo "   claude not found — skipped"
fi

if (( E2E )); then
  echo "==> Playwright"
  (cd e2e && npm ci --no-fund --no-audit && npx playwright install chromium)
fi

cat <<'MSG'

Done. One-time manual steps (need a human):
  - Claude Code: start `claude` in this repo and approve the project MCP server "playwright" (.mcp.json).
  - Codex: trust this project so .codex/config.toml is loaded (Codex asks on first run).
  - Start the app: docker compose up -d --wait && docker compose exec -T app php artisan migrate --force
  - Check everything: scripts/verify-ai.sh && scripts/verify.sh
MSG

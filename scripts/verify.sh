#!/usr/bin/env bash
# Local quality gate — the subset of CI (.github/workflows/ci.yml) that is cheap to run locally.
# Not run here (CI only): semgrep, actionlint. Untracked new files are not secret-scanned until `git add`.
# Linux hosts: containers run as root, so files they create (vendor/, test-results/) are root-owned.
# Usage: scripts/verify.sh [--e2e] [--security]
#   default   : composer validate, PHP 8.6 lint, PHPUnit 13 (MariaDB scrumwala_test), gitleaks (history + uncommitted), hook tests
#   --e2e     : + Playwright E2E/a11y smoke (needs `docker compose up -d --wait` + migrations)
#   --security: + composer audit (informational)
# Requires: docker (compose v2+), jq. Exit code != 0 when any blocking check fails.
set -uo pipefail
cd "$(dirname "$0")/.."

E2E=0; SEC=0
for a in "$@"; do case "$a" in --e2e) E2E=1;; --security) SEC=1;; *) echo "unknown option $a"; exit 2;; esac; done

GITLEAKS_IMAGE="ghcr.io/gitleaks/gitleaks:v8.30.1@sha256:c00b6bd0aeb3071cbcb79009cb16a60dd9e0a7c60e2be9ab65d25e6bc8abbb7f"
COMPOSER_AUDIT_IMAGE="composer:2.11.3@sha256:5b2137f112f939a92788ceb5e55f54859d9dbf467a44037cf7760bdda949f365"
results=(); rc=0
run() { # $1=name, rest=command
  local name="$1"; shift
  echo "::: $name"
  if "$@"; then results+=("PASS  $name"); else results+=("FAIL  $name"); rc=1; fi
}
info() { local name="$1"; shift; echo "::: $name (informational)"; "$@" && results+=("PASS  $name") || results+=("WARN  $name"); }

[[ -f .env ]] || { echo "Missing .env — run scripts/setup-ai.sh first"; exit 2; }
[[ -d vendor ]] || docker compose run --rm -T app composer install --no-interaction --no-scripts --prefer-dist -q

run "composer validate"  docker compose run --rm -T app composer validate --no-check-lock --no-check-publish -q
run "php -l (PHP 8.6)"   docker compose run --rm -T app sh -c \
  'find app bootstrap config database routes tests resources/lang -name "*.php" -not -path "bootstrap/cache/*" -print0 | xargs -0 -n1 php -l >/dev/null'
run "phpunit"            docker compose run --rm -T app vendor/bin/phpunit --log-junit test-results/phpunit-junit.xml
run "gitleaks (history, new leaks)" docker run --rm -v "$PWD":/repo -w /repo "$GITLEAKS_IMAGE" \
  git --redact --no-banner --baseline-path .gitleaks-baseline.json .
run "gitleaks (uncommitted changes)" docker run --rm -v "$PWD":/repo -w /repo "$GITLEAKS_IMAGE" \
  git --pre-commit --redact --no-banner .
run "guard hook tests"   scripts/test-guard-hook.sh >/dev/null

if (( SEC )); then
  info "composer audit" docker run --rm -v "$PWD":/app -w /app "$COMPOSER_AUDIT_IMAGE" audit --locked --format=summary
fi
if (( E2E )); then
  run "playwright e2e" sh -c 'cd e2e && { [ -d node_modules ] || npm ci --no-fund --no-audit; } && npx playwright test'
fi

echo; printf '%s\n' "${results[@]}"
exit $rc

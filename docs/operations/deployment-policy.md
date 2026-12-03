# CI/CD, deployment & operations policy

Read when: changing CI, preparing a release, or anything about environments/monitoring.

## Current state (2026-12-03)

- No hosting target, staging, or production deployment is defined in this repository. Therefore there is **no CD
  pipeline, no release workflow, no SBOM/monitoring stack** — those were intentionally not created (see
  `docs/ai/oss-registry.md`, Deferred). Do not invent infrastructure; ask the owner first.
- CI: GitHub Actions (`.github/workflows/ci.yml` on PR + push to `master`; `nightly.yml` daily).

## CI gates {#ci-gates}

| Job | Blocking | What |
|---|---|---|
| `test` | yes | composer validate, PHP 8.6 `php -l`, PHPUnit 13 on MariaDB (JUnit artifact), guard-hook tests — **red until T8 (`ExampleTest`) is resolved** |
| `e2e` | yes | Playwright smoke desktop+mobile + axe (new critical a11y); independent of `test` |
| `secrets` | yes | gitleaks full history, new leaks vs `.gitleaks-baseline.json` |
| `sast` | yes on PRs (new findings vs base), report on push | semgrep `p/php` |
| `workflow-lint` | yes | actionlint |
| `dependency-audit` | no (informational) | `composer audit` — clean since ADR 0002; making it blocking is a CI-gate change for a human (follow-up) |
| nightly `trivy`, `semgrep-full` | no (evidence) | dependency/misconfig/secret report, full SAST |
| AI review (Claude `/code-review`, Codex `/review`) | no (advisory) | humans decide |

Making a job blocking for merges requires branch protection "required status checks" — a **human** GitHub setting.
Recommended: require `test`, `e2e`, `secrets`, `sast`, `workflow-lint`; require 1 approval + Code Owners; disallow force
push to `master`.

CI hygiene already applied: least-privilege `permissions`, SHA-pinned actions, digest-pinned images, no secrets,
`concurrency` cancels superseded PR runs, `timeout-minutes` on every job, vendor cache keyed on `composer.lock`,
artifacts retained 7–30 days.

## When a deployment target is introduced (Critical track + ADR)

Use the `shipping-and-launch` skill and add, in this order:
1. Production image (separate from `docker/php/Dockerfile`, which is dev-only) — after the PHP/Laravel upgrade.
2. `deploy-staging` on push to `master` → smoke test (`e2e` against staging URL with `BASE_URL`).
3. `release` on tag: re-run gates, SBOM (`anchore/sbom-action`), migration dry-run, release notes, **GitHub
   Environment `production` with required reviewers**, `concurrency: production` (no double deploy), OIDC to the cloud
   (no long-lived keys), post-deploy smoke + alert check.
4. Rollback: redeploy previous image tag; migrations must be backward compatible (expand/contract, see
   `deprecation-and-migration`). Backup DB before any migrating release.
5. Monitoring: prefer the host's managed metrics/logs + an uptime check; add OpenTelemetry/Prometheus/Grafana only if
   the host offers nothing adequate.

## Runbooks

- `docs/operations/runbooks/local-environment.md` — start/stop/reset the Docker stack, logs, common failures.

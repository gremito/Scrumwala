# OSS Registry

Read when: adding, updating or removing any tool, skill, MCP server, hook, GitHub Action or image.
Facts verified against the upstream repos/registries on **2026-12-03**. Licenses = SPDX from GitHub.
Categories: **Core** (always) · **Recommended** (adopted for this project) · **Optional** (personal, opt-in) ·
**Deferred** (not now; trigger noted) · **Rejected** (not suitable).

## Adopted

| Tool | Version / pin | License | Category | Purpose | Location | Agents | Update / remove |
|---|---|---|---|---|---|---|---|
| [agents.md](https://github.com/agentsmd/agents.md) format | spec (no releases) | MIT | Core | shared agent rules | `AGENTS.md`, `CLAUDE.md` (`@AGENTS.md`) | all | edit by PR |
| [GitHub Spec Kit](https://github.com/github/spec-kit) `specify-cli` | v1.4.7 (git tag) | MIT | Core | SDD: spec → plan → tasks | `.specify/`, `.claude/skills/speckit-*`, `.agents/skills/speckit-*`, `specs/` | Claude, Codex | `scripts/update-ai.sh speckit <tag>` → `specify integration upgrade`; uninstall: `specify integration uninstall <name>` |
| [vercel-labs/skills](https://github.com/vercel-labs/skills) CLI | 1.10.0 (npx) | MIT | Core | install/lock Agent Skills project-scoped | `skills-lock.json` | all | run with `DISABLE_TELEMETRY=1` (set in scripts) |
| [addyosmani/agent-skills](https://github.com/addyosmani/agent-skills) (5 of 26 skills) | tag 0.6.19 / commit 57d90c8b28 | MIT | Recommended | CI/CD, security, shipping, deprecation/migration, ADR guidance | `.agents/skills/` (canonical) + symlinks in `.claude/skills/` | Claude, Codex | `npx skills@1.10.0 update -p` / `remove <skill>` |
| [obra/superpowers](https://github.com/obra/superpowers) | 7.0.2 via `claude-plugins-official` | MIT | Recommended | TDD, debugging, verification, worktrees, review requests | Claude plugin cache; enabled in `.claude/settings.json` `enabledPlugins` | Claude (Codex: Optional user install via `/plugins`) | `claude plugin update superpowers@claude-plugins-official`; remove: `claude plugin uninstall … --scope project`. Telemetry off via `SUPERPOWERS_DISABLE_TELEMETRY=1` |
| [microsoft/playwright-mcp](https://github.com/microsoft/playwright-mcp) | `@playwright/mcp@0.0.86` | Apache-2.0 | Recommended | AI exploratory browser QA | `.mcp.json`, `.codex/config.toml` | Claude, Codex | change pin in both files; `--isolated`, localhost-only origins |
| [Playwright](https://github.com/microsoft/playwright) `@playwright/test` | 1.65.2 | Apache-2.0 | Recommended | E2E smoke | `e2e/` (lockfile) | CI/humans | `npm i -D -E @playwright/test@x` in `e2e/` |
| [axe-core](https://github.com/dequelabs/axe-core) `@axe-core/playwright` | 4.14.1 | MPL-2.0 (unmodified use, OK) | Recommended | a11y checks | `e2e/` | CI | as above |
| PHPUnit | 13.4.8 (composer.lock) | BSD-3-Clause | Core | unit/feature tests | `vendor/` | all | Renovate (major needs approval) |
| laravel/framework | 13.45.0 (composer.lock) | MIT | Core | application framework | `composer.json` | all | Renovate; majors = Critical track (ADR 0002) |
| laravel/ui | 4.6.3 | MIT | Core | auth controller traits (login/register/reset) | `app/Http/Controllers/Auth/` | — | Renovate |
| [laravel/ai](https://github.com/laravel/ai) (+ symfony/yaml 8.2.0) | 1.5.0 (`^1.5`, composer.lock) | MIT | Recommended | app AI SDK (agents, structured output, fakes); conversation tables via migration `2026_12_03_092859_create_agent_conversations_table` | `config/ai.php`, `app/Ai/` | — | Renovate; provider keys only in `.env` (placeholders in `.env.example`); tests use `::fake()` (spec 002) |
| [Laravel Boost](https://github.com/laravel/boost) (+ laravel/mcp 1.3.0, laravel/roster 1.1.0, orchestra/sidekick 1.2.23) | 2.11.1 (`^2.11`, require-dev) | MIT | Recommended | dev MCP server (schema, read-only DB query, logs, `search-docs`) + 4 skills | `.mcp.json`, `.codex/config.toml` (run via `docker compose exec -T app php artisan boost:mcp`), `boost.json`, `.claude/skills/` + `.agents/skills/` (`ai-sdk-development`, `infer-conventions`, `laravel-best-practices`, `testing-best-practices`) | Claude, Codex | `php artisan boost:update` (in container); installed with `--mcp --skills` only — **no guidelines** in AGENTS.md/CLAUDE.md; `deploying-to-cloud` skill and `cloud` removed (no hosting defined). `search-docs` sends queries to Laravel's hosted docs API |
| laravel/tinker, laravel/pint, mockery, nunomaduro/collision, fakerphp/faker | 3.2.0 / 1.32.3 / 1.6.15 / 8.9.6 / 1.24.1 | MIT | Core (tinker) / dev | REPL, formatter (not enforced yet), test helpers | `composer.json` | — | Renovate |
| Bootstrap · jQuery · jQuery UI (CDN) | 5.3.9 · 4.1.0 · 1.14.2 (cdnjs, SRI) | MIT | Core | UI | `resources/views/app.blade.php` | — | manual: bump version + recompute SRI (`openssl dgst -sha512 -binary \| base64`) |
| [Docker Compose](https://github.com/docker/compose) | v2+ (local 29.10.1 engine) | Apache-2.0 | Core | dev/test runtime | `compose.yaml`, `docker/php/Dockerfile` | all | image digests pinned |
| php:8.6.0-apache image | digest `17e914da…` (+ mbstring, pdo_mysql, zip; Composer 2.11.3) | PHP/Debian | Core | runtime (dev/CI only) | `docker/php/Dockerfile` | — | Renovate (minor/major need approval) |
| mariadb | 13.1.2 (latest stable) @ `396c449c…` | GPL-2.0 (server, used as a service) | Core | dev/test DB (+ `scrumwala_test`) | `compose.yaml`, `docker/db/init/` | — | Renovate (minor/major need approval) |
| [gitleaks](https://github.com/gitleaks/gitleaks) | v8.30.1 image @ `c00b6bd0…` | MIT | Core | secret scan (baseline) | `scripts/verify.sh`, CI | — | bump tag+digest |
| [semgrep](https://github.com/semgrep/semgrep) CE | 1.188.0 image @ `6b9720fe…`, rules `p/php` | LGPL-2.1 (engine); registry rules: Semgrep Rules License v1.0 (internal use OK; not OSI) | Recommended | SAST | CI | — | bump tag+digest; `--metrics off` |
| [actionlint](https://github.com/rhysd/actionlint) | 1.7.12 image @ `b1934ee5…` | MIT | Core | workflow lint | CI | — | bump |
| [trivy](https://github.com/aquasecurity/trivy) | 0.77.0 image @ `6c905f47…` | Apache-2.0 | Recommended | vuln/misconfig report (nightly) | `nightly.yml` | — | **never** `latest`; trivy-action not used (GHSA-69fq-xp46-6x23) |
| composer audit | Composer 2.11.3 image @ `5b2137f1…` | MIT | Core | dependency advisories | CI (informational) | — | bump |
| [Renovate](https://github.com/renovatebot/renovate) (hosted app) | config only | AGPL-3.0 (hosted app; nothing self-hosted) | Recommended | pin/digest update PRs | `renovate.json` (validated) | — | **human must install the GitHub App** |
| GitHub Actions | checkout v7.0.1, cache v5.1.0, upload-artifact v7.0.2, setup-node v7.2.0 — all by SHA | MIT | Core | CI | `.github/workflows/` | — | Renovate (`helpers:pinGitHubActionDigests`) |
| [Laravel Rust](https://github.com/laravel/rust-framework) crate `laravel-rust` (beta 0.x) | `=0.2.0` (exact pin, `rust/Cargo.lock`), feature `database-mysql` only | MIT | Recommended (migration target, not in production) | framework for the Rust port (spec 003, ADR 0003) | `rust/` | — | bump the exact pin deliberately (0.x may break APIs; read upstream `UPGRADE.md`); verified 2026-12-04 |
| [laravel/rust](https://github.com/laravel/rust) starter app | v0.2.0 (commit `46f2828`, tarball sha256 `57ab5146…`) | MIT | Recommended | initial `rust/` scaffold (copied once, then owned by this repo) | `rust/` | — | not tracked upstream; compare with new tags by hand. Its `AGENTS.md`/`CLAUDE.md`/`.agents/skills`/`.github` were **not** imported (see Deferred) |
| rust image | `1.100.1-slim-bookworm` @ `e7e97f5b…` (+ curl) | MIT/Apache-2.0 (Rust), Debian | Core (for `rust/` only) | toolchain for the Rust port (dev/CI only); compose profile `rust` | `docker/rust/Dockerfile`, `compose.yaml` | — | bump tag+digest |

## Optional (personal, not configured in repo)

| Tool | Why optional | How (user-level, needs your decision) |
|---|---|---|
| Superpowers for Codex | Codex parity for TDD/debugging skills | Codex CLI `/plugins` → Superpowers |
| [Context7](https://github.com/upstash/context7) 4.9.3 (MIT) | up-to-date library docs; hosted service, API key recommended, sends queries externally | `claude mcp add --scope user context7 …` |
| [GitHub MCP](https://github.com/github/github-mcp-server) v2.3.0 (MIT) | `gh` CLI already covers PR/issue work with less privilege | if used: `--read-only`, fine-grained PAT |

## Deferred (trigger to revisit)

| Tool | Version checked | License | Reason | Trigger |
|---|---|---|---|---|
| [garrytan/gstack](https://github.com/garrytan/gstack) | v1.106.5.0 | MIT | documented install is user-global (`~/.claude/skills`), needs Bun, adds 3 hooks to `~/.claude/settings.json`, second-model reviews send code out by default; overlaps Spec Kit/Superpowers/built-in review | team adopts it for product/QA rituals — install with `--no-destructive-guard` etc. after review |
| [affaan-m/ECC](https://github.com/affaan-m/ECC) (ex everything-claude-code) | v2.2.3 | MIT | 72 agents/328 skills; our need (guard hook, rules) met with ~60 lines | need for memory/continuous-learning → `npx ecc-universal@2.2.3 setup --profile minimal --claude-scope project` |
| [oraios/serena](https://github.com/oraios/serena) | v2.1.0 | GPL-3.0-or-later (app) + MIT (SolidLSP) | ~40 PHP files — grep/LSP-free reading is enough; GPL use as a local tool is fine but needs your approval | code base grows / after upgrade |
| [phuryn/pm-skills](https://github.com/phuryn/pm-skills) | v2.3.0 | MIT | Spec Kit specify/clarify covers requirement capture for a maintenance-mode app | active product discovery work |
| [tt-a1i/archify](https://github.com/tt-a1i/archify) | v3.3.4 | Apache-2.0 | installs from archify.si (not GitHub), update check; Mermaid suffices | need for rich diagrams |
| UI/UX skills (ui-ux-pro-max, tasteskill, designer-skills, awesome-design-md-jp) | — | various | legacy Bootstrap 3 UI, documented in DESIGN.md; redesign not planned | UI redesign project |
| syft / anchore sbom-action | v1.57.2 / v0.24.4 | Apache-2.0 | no release artifacts yet | first release pipeline |
| ZAP baseline | v2.17.1 / action v0.15.0 | Apache-2.0 | needs a deployed/staging URL to be meaningful | staging exists |
| reviewdog | v0.21.3 | MIT | actionlint/semgrep already annotate via logs; one less token-scoped tool | PR inline annotations wanted |
| Locust | 2.48.0 | MIT | no SLA / hosting | performance requirement |
| OpenTelemetry Collector, Prometheus, Grafana (AGPL-3.0), Uptime Kuma | current | various | nothing deployed; prefer host-managed monitoring | production hosting decided |
| OpenTofu, Checkov | v1.13.11 / 3.4.14 | MPL-2.0 / Apache-2.0 | no IaC | infra as code introduced |
| laravel/rust starter's agent files (`AGENTS.md`, `CLAUDE.md`, 8 skills in `.agents/skills/`) and `.github/workflows/ci.yml` | v0.2.0 | MIT | third-party agent instructions need review against our AGENTS.md before loading (a nested `CLAUDE.md` would auto-load); the CI file targets PostgreSQL and would not run from `rust/` | Rust porting work starts (spec 003 tasks) — review, then add as skills / a `ci.yml` job (CI change needs human approval) |
| Schemathesis, Prism, openapi-generator, OpenAPI spec | — | MIT/Apache-2.0 | no JSON API | API added (write OpenAPI first) |

## Rejected (not applicable)

Appium / appium-mcp (no mobile app) · promptfoo / deepeval (no LLM features) · React Native agent skills, Unity MCP,
Unity CLI Loop (stack mismatch) · OpenSpec (Spec Kit chosen; one SDD framework) · gitleaks-action (EULA; binary used) ·
trivy-action (tag-hijack history; pinned image used).

## Adding a new entry (checklist)

Read README + LICENSE + source of anything that runs (scripts/hooks/MCP) · confirm maintenance & latest release · check
network/telemetry/API keys · pick project scope · pin version/SHA/digest · check overlap with the routing table ·
estimate token cost (number of skills/tools loaded) · add a row here · update `docs/development/skill-routing.md`.

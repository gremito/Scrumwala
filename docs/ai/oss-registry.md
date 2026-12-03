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
| PHPUnit | 4.7.3 (composer.lock) | BSD-3-Clause | Core | unit/HTTP tests | `vendor/` | all | with framework upgrade |
| [Docker Compose](https://github.com/docker/compose) | v2+ (local 29.10.1 engine) | Apache-2.0 | Core | dev/test runtime | `compose.yaml`, `docker/php/Dockerfile` | all | image digests pinned |
| php:7.0-apache image | digest `1d34b2e4…` | PHP/Debian | Core | legacy runtime (dev/CI only) | `docker/php/Dockerfile` | — | Renovate digest PRs |
| mariadb | 10.11 @ `aed943ea…` | GPL-2.0 (server, used as a service) | Core | dev/test DB | `compose.yaml` | — | Renovate digest PRs |
| [gitleaks](https://github.com/gitleaks/gitleaks) | v8.30.1 image @ `c00b6bd0…` | MIT | Core | secret scan (baseline) | `scripts/verify.sh`, CI | — | bump tag+digest |
| [semgrep](https://github.com/semgrep/semgrep) CE | 1.188.0 image @ `6b9720fe…`, rules `p/php` | LGPL-2.1 (engine); registry rules: Semgrep Rules License v1.0 (internal use OK; not OSI) | Recommended | SAST | CI | — | bump tag+digest; `--metrics off` |
| [actionlint](https://github.com/rhysd/actionlint) | 1.7.12 image @ `b1934ee5…` | MIT | Core | workflow lint | CI | — | bump |
| [trivy](https://github.com/aquasecurity/trivy) | 0.77.0 image @ `6c905f47…` | Apache-2.0 | Recommended | vuln/misconfig report (nightly) | `nightly.yml` | — | **never** `latest`; trivy-action not used (GHSA-69fq-xp46-6x23) |
| composer audit | Composer 2.11.3 image @ `5b2137f1…` | MIT | Core | dependency advisories | CI (informational) | — | bump |
| [Renovate](https://github.com/renovatebot/renovate) (hosted app) | config only | AGPL-3.0 (hosted app; nothing self-hosted) | Recommended | pin/digest update PRs | `renovate.json` (validated) | — | **human must install the GitHub App** |
| GitHub Actions | checkout v7.0.1, cache v5.1.0, upload-artifact v7.0.2, setup-node v7.2.0 — all by SHA | MIT | Core | CI | `.github/workflows/` | — | Renovate (`helpers:pinGitHubActionDigests`) |

## Optional (personal, not configured in repo)

| Tool | Why optional | How (user-level, needs your decision) |
|---|---|---|
| Superpowers for Codex | Codex parity for TDD/debugging skills | Codex CLI `/plugins` → Superpowers |
| [Context7](https://github.com/upstash/context7) 4.9.3 (MIT) | up-to-date library docs; hosted service, API key recommended, sends queries externally; little value for Laravel 5.1 | `claude mcp add --scope user context7 …` |
| [GitHub MCP](https://github.com/github/github-mcp-server) v2.3.0 (MIT) | `gh` CLI already covers PR/issue work with less privilege | if used: `--read-only`, fine-grained PAT |

## Deferred (trigger to revisit)

| Tool | Version checked | License | Reason | Trigger |
|---|---|---|---|---|
| [Laravel Boost](https://github.com/laravel/boost) | v2.11.1 | MIT | requires PHP ^8.2 + Laravel ^12.41.1 | after upgrade ADR completes |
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
| Schemathesis, Prism, openapi-generator, OpenAPI spec | — | MIT/Apache-2.0 | no JSON API | API added (write OpenAPI first) |

## Rejected (not applicable)

Appium / appium-mcp (no mobile app) · promptfoo / deepeval (no LLM features) · React Native agent skills, Unity MCP,
Unity CLI Loop (stack mismatch) · OpenSpec (Spec Kit chosen; one SDD framework) · gitleaks-action (EULA; binary used) ·
trivy-action (tag-hijack history; pinned image used).

## Adding a new entry (checklist)

Read README + LICENSE + source of anything that runs (scripts/hooks/MCP) · confirm maintenance & latest release · check
network/telemetry/API keys · pick project scope · pin version/SHA/digest · check overlap with the routing table ·
estimate token cost (number of skills/tools loaded) · add a row here · update `docs/development/skill-routing.md`.

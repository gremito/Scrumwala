# 0001. AI-native development environment for the legacy Laravel 5.1 code base

- Status: accepted
- Date: 2026-12-03
- Track: Critical (agent permissions, CI gates, dev runtime)

## Context
Scrumwala is a 2015–2016 Laravel 5.1 app (locked v5.1.1) with one PHPUnit test, no CI, no specs, no agent
configuration. The maintainer uses Claude Code, Codex and OpenCode. Host PHP is 8.5, which cannot run Laravel 5.1;
the app's encryption config needs ext-mcrypt (PHP ≤ 7.1).

## Decision
1. **Runtime**: Docker Compose dev/test stack — PHP 7.0 + mcrypt (Debian 9 archive) + MariaDB 10.11 — used identically by
   humans, agents and CI.
2. **Rules**: `AGENTS.md` is the single source of agent rules; `CLAUDE.md` imports it; details live in `docs/` and are
   loaded on demand.
3. **Specs**: GitHub Spec Kit 1.4.7 (Claude + Codex integrations, event hooks disabled) owns spec → plan → tasks.
   OpenSpec not adopted (no existing spec base; one SDD framework only).
4. **Process skills**: Superpowers 7.0.2 (Claude plugin, project-enabled) for TDD/debugging/verification inside Spec Kit
   tasks; 5 selected addyosmani/agent-skills (CI/CD, security, shipping, deprecation/migration, ADRs) via the `skills`
   CLI with a lockfile.
5. **Not adopted now**: gstack (user-global install + global hooks + code sent to second model by default), ECC (328
   skills; we wrote a small guard hook instead), Serena (GPL-3.0, small code base), Laravel Boost (needs Laravel ≥12.41 /
   PHP ≥8.2), pm-skills/archify/UI skills/monitoring/IaC (no current need). Details: `docs/ai/oss-registry.md`.
6. **Safety is enforced technically**: Claude permissions + PreToolUse guard hook, Codex sandbox, MCP origin allowlist,
   least-privilege CI with pinned actions/images, gitleaks/semgrep gates.

## Consequences
- + Reproducible env on any machine with Docker; agents can run the real test suite.
- + Low context overhead: ~150-line AGENTS.md + 14 skill descriptions.
- − Dev image relies on unauthenticated EOL Debian packages (accepted for dev/CI only).
- − Superpowers via marketplace is not commit-pinned (version recorded; update deliberately).
- Follow-up: framework/PHP upgrade ADR (T1/T2/T4), ownership scoping (T3), then revisit Laravel Boost.

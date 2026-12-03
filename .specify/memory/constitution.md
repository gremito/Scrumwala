# Scrumwala Constitution

Used by `/speckit-plan` ("Constitution Check") and `/speckit-analyze`. Project rules themselves live in
`AGENTS.md` and the docs it links; this file lists only the **non-negotiable gates** a spec/plan must pass.
If this file and `AGENTS.md` disagree, `AGENTS.md` wins and this file must be fixed.

## Core Principles

### I. Runs on the locked platform
Every plan must work on PHP 8.6 + Laravel 13 (Docker image `docker/php/Dockerfile`, ADR 0002) unless the spec is itself
platform-upgrade work with an approved ADR. New dependencies need a PHP 8.6 / Laravel 13-compatible, maintained,
permissively licensed version.

### II. Tests first for behaviour changes (NON-NEGOTIABLE)
Every user-visible behaviour change has acceptance criteria in `spec.md` and a failing PHPUnit test written before the
implementation (`docs/qa/testing-policy.md`). Existing tests are never weakened, skipped or deleted to make a change pass.

### III. Data integrity of issue ordering
Changes touching `issues.sort_prev/sort_next`, sprint membership or status transitions must keep the linked list
consistent, run inside a DB transaction and include regression tests (`docs/architecture/architecture-rules.md` rule 5).

### IV. Security by default
Auth middleware on every non-auth route, FormRequest validation on every write, escaped Blade output, no secrets in
git. Auth/authz, personal data, schema-destructive or infra changes follow the **Critical track**
(`docs/development/workflow.md`) with threat notes and an ADR.

### V. Smallest change that satisfies the spec
No speculative abstractions, no framework-wide refactors inside a feature. One spec → one plan → one tasks list; no
parallel plans from other tools (`docs/development/skill-routing.md`).

## Governance

- Amend via PR that updates this file and, if needed, `AGENTS.md`, with an ADR for principle changes.
- Version follows SemVer (MAJOR = principle removed/redefined).

**Version**: 1.1.0 | **Ratified**: 2026-12-03 | **Last Amended**: 2026-12-03 (principle I platform → PHP 8.6 / Laravel 13, ADR 0002)

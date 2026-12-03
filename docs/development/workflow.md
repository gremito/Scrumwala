# Development workflow (Fast / Standard / Critical)

Read when: starting any task. Pick the track by **risk and business impact, not line count**. When unsure, pick the
higher track. Skills named here are defined in `docs/development/skill-routing.md`.

## Choosing a track

| Signal | Track |
|---|---|
| Typo/copy, CSS tweak, doc-only, isolated bug with obvious cause, test-only addition | **Fast** |
| New screen/endpoint, behaviour change, refactor across files, new dependency | **Standard** |
| Auth/login/registration/password reset, ownership/permissions, data deletion, migrations that alter/drop, issue-ordering linked list, mail/cron, `config/` security settings, Docker/CI/agent-permission changes, framework/PHP upgrade, production incident | **Critical** |

## Fast track

1. Read the relevant code; confirm the expected behaviour (ask if ambiguous).
2. Bug: reproduce with a failing test first (Superpowers `systematic-debugging` → `test-driven-development`).
   Copy/CSS: no test required, but capture before/after evidence.
3. Change the minimum. No new spec/plan documents.
4. `scripts/verify.sh` (add `--e2e` if UI/JS changed).
5. Self-review the diff; report per AGENTS.md "Reporting".

## Standard track

1. **Requirements**: `/speckit-specify` → `specs/NNN-name/spec.md` (user stories + acceptance criteria). Use
   `/speckit-clarify` when anything is ambiguous. Human approves the spec.
2. **Impact analysis + design**: `/speckit-plan` (passes the constitution check in `.specify/memory/constitution.md`).
   Note affected routes, models, views, migrations, tests.
3. **Tasks**: `/speckit-tasks` → `tasks.md`; optionally `/speckit-analyze` for consistency.
4. **Implement**: follow `tasks.md` task by task with Superpowers `test-driven-development` (red → green → refactor).
   `tasks.md` **is** the plan — do not create a second plan with Superpowers `writing-plans`/`brainstorming`.
5. **Verify**: `scripts/verify.sh` (+ `--e2e` for UI) and Superpowers `verification-before-completion`.
6. **Review**: independent review (different session/agent; see agent-collaboration.md). Fix or answer every finding.
7. **QA**: acceptance criteria walk-through; exploratory pass with Playwright MCP for UI work.
8. **Docs**: update DESIGN.md / architecture-rules / README / AGENTS.md if behaviour or rules changed.
9. **PR**: fill `.github/pull_request_template.md` with real evidence.

## Critical track (Standard + the following)

- **Before planning**: risk analysis + threat model (STRIDE notes in `plan.md`; skill `security-and-hardening`).
- **ADR** in `docs/architecture/adr/` (skill `documentation-and-adrs`); upgrades also use `deprecation-and-migration`.
- **Independent design review** of `plan.md` before implementation (different agent/model or human).
- **Data**: backup command + verified restore, data-integrity checks (row counts, linked-list consistency query),
  forward migration + rollback plan written down and rehearsed on a copy.
- **Security review** of the diff (separate session using `security-and-hardening` checklist) + full `scripts/verify.sh --security --e2e`.
- **Staging verification**: no staging exists today → rehearse in local Docker with a production-like data copy
  (anonymised); record it. See `docs/operations/deployment-policy.md`.
- **Human approval** recorded in the PR before merge/deploy. AI agents never merge or deploy Critical changes.

## Handover between tools

Spec Kit artifacts (`specs/NNN-*/spec.md`, `plan.md`, `tasks.md`) are the contract. Superpowers, Codex, or a reviewer
start from them plus the git diff and the latest `scripts/verify.sh` output — never from chat memory.

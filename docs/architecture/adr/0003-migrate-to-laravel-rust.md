# 0003. Migrate Scrumwala to Laravel Rust by a single cut-over (approach A)

- Status: proposed (preparation accepted on human approval of the PR; the cut-over itself needs a separate approval)
- Date: 2026-12-04
- Deciders: repository owner (approval pending); prepared by Claude Code
- Track: Critical

## Context
Laravel released **Laravel Rust** (crate `laravel-rust`, MIT) as a beta on 2026-12-01: Laravel's conventions rebuilt on
Axum/Tokio, compiled to a single binary, with MariaDB support, Jinja (MiniJinja) views, compile-time checked inputs and
authorization. The research write-up `docs/design/laravel-rust-migration.md` found that porting Scrumwala is
technically possible but mostly a rewrite (Blade → Jinja, no SMTP transport, password-reset tokens in the cache, UTC
scheduler, no `laravel/ai` equivalent, tests rewritten), that the official migration guidance is limited to "PHP stays
supported" and "run both side by side on one database", and that session/cookie compatibility between the two is
undocumented. The owner decided to start the migration. Spec: `specs/003-laravel-rust-migration/spec.md`.

## Decision
We migrate with **approach A (single cut-over)** from the research write-up:

1. The Rust port lives in `rust/` in this repository, started from the official starter `laravel/rust` v0.2.0, with
   `laravel-rust` pinned exactly (`=0.2.0`, feature `database-mysql`) and built only in Docker
   (`docker/rust/Dockerfile`, compose profile `rust`, Rust 1.100.1). The PHP app stays the only production
   implementation and is not changed by the migration work.
2. Equivalence is proven by **language-agnostic contract tests** (HTTP contract `specs/001-platform-upgrade/contracts/
   http-routes.md` + existing Playwright E2E) that pass against the PHP app first, then against the Rust app.
   Issue-ordering cases from `tests/Feature/IssueOrderingTest.php` must give identical links on both.
3. Behaviour is ported as-is, known bugs included (T3, T11); fixes go in separate specs. T12 (XSS) and T13 (DB in
   views) are removed by construction (auto-escaping, no queries in templates; `|safe` is forbidden).
4. At cut-over all sessions, remember-me cookies and outstanding password-reset tokens are invalidated (everyone signs
   in again). Existing bcrypt `$2y$` hashes must verify unchanged — if they do not, the cut-over is stopped.
5. The existing MariaDB schema is reused unchanged (imported as the Rust baseline); PHP-side schema changes are frozen
   during the port.
6. **Cut-over is gated**: it needs this ADR accepted for the cut-over, a decision on running a 0.x framework in
   production (or waiting for 1.0), the open questions Q1–Q7 of the spec resolved, a staging rehearsal of cut-over and
   rollback, and human approval.

## Alternatives considered
| Option | Pros | Cons | Why not |
|---|---|---|---|
| B: gradual, both apps on one DB behind a proxy (official path) | rollback per URL; officially described | needs shared sessions/cookies between PHP and Rust — undocumented; long dual maintenance | biggest unknown for a ~30-route app |
| C: port only hot/batch parts | avoids session sharing | two stacks indefinitely; Scrumwala has no hot path | no benefit today |
| Wait for 1.0 before any work | avoids beta churn | delays learning the real gaps | owner chose to start; preparation work is cheap to rebase, the cut-over stays gated on Q6 |
| Separate repository for the port | clean history | contracts/tests/docs split across repos | contract tests must run against both from one place |
| `laravel new --rust` on the host | official path | needs a global rustup install on the host (AGENTS.md §11) | same starter fetched directly and built in Docker instead |

## Consequences
- Positive: compile-time checks for columns, inputs, authorization and secrets; auto-escaped templates; single binary.
- Negative: beta framework (API breaks before 1.0 — every bump is deliberate and read against upstream `UPGRADE.md`);
  slower builds (cold build of the dependency tree takes minutes); Rust review skills are required; nearly all
  docs (AGENTS.md, architecture-rules, DESIGN.md, README, oss-registry) change at cut-over.
- Starter defaults not yet adapted (to be handled in spec 003 tasks): Inertia/React frontend (Scrumwala keeps its
  Bootstrap + jQuery UI per `DESIGN.md`), starter migrations (`users`/`sessions`/`cache`/`jobs`) that differ from the
  existing schema, third-party agent files and CI from the starter (not imported; see `docs/ai/oss-registry.md`).
- CI: no Rust job yet; adding one changes CI gates and needs human approval.
- Rollback: before cut-over, delete `rust/`, `docker/rust/`, `docker/db/init/02-rust-db.sql` and the compose `rust`
  service — nothing in the PHP app depends on them. After cut-over, restart the PHP app against the same database
  (valid as long as the schema was not changed); users sign in again.

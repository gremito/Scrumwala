# Implementation Plan: Platform upgrade to current, supported versions

**Branch**: `chore/upgrade-laravel-latest` | **Date**: 2026-12-03 | **Spec**: [spec.md](spec.md)

**Input**: Feature specification from `specs/001-platform-upgrade/spec.md` · Track: **Critical** · ADR:
[0002](../../docs/architecture/adr/0002-platform-upgrade-php86-laravel13.md)

## Summary

Move Scrumwala from PHP 7.0 / Laravel 5.1 to PHP 8.6 / Laravel 13 and every other dependency to its latest stable
version, preserving behaviour. Approach (research R1): restructure onto the Laravel 13 skeleton layout and port each
class with unchanged logic, guarded by new characterization feature tests (written first, run on the new platform) and
the existing Playwright smoke suite.

## Technical Context

**Language/Version**: PHP 8.6.0 (Docker `php:8.6.0-apache`, digest-pinned)

**Primary Dependencies**: Laravel 13.45, laravel/ui 4.6 (auth traits), laravel/tinker 3; front-end Bootstrap 5.3.9,
jQuery 4.1.0, jQuery UI 1.14.2 (CDN + SRI)

**Storage**: MariaDB 13.1.2 (dev/CI); schema unchanged

**Testing**: PHPUnit 13.4 (feature tests, `RefreshDatabase` on MariaDB `scrumwala_test`); Playwright 1.65.2 + axe 4.14.1

**Target Platform**: Linux container (Apache + mod_php), dev/CI only — no production hosting defined

**Project Type**: server-rendered web application (monolith)

**Performance Goals**: no regression observable by users (pages render in the same order of magnitude)

**Constraints**: no destructive schema change, existing migration files untouched, URLs unchanged, bcrypt hashes valid

**Scale/Scope**: ~2.6k PHP LOC, 7 models, 8 controllers, 33 Blade views, 1 console command

## Constitution Check

| Principle | Status |
|---|---|
| I. Runs on the locked platform | **Exception by design** — this spec *is* the platform-upgrade work; ADR 0002 records it. After merge, constitution I must be amended to "PHP 8.6 + Laravel 13" (PR with this change; AGENTS.md / constitution edits need human confirmation). |
| II. Tests first | Characterization tests (T-tasks in Phase 2) are written before porting each area; none weakened/skipped; `ExampleTest` (T8) keeps its assertion. |
| III. Issue-ordering integrity | Logic ported verbatim; multi-row ordering updates wrapped in `DB::transaction()` (architecture rule 5); dedicated linked-list tests for add/reorder/sprint-move/archive. |
| IV. Security by default | Auth middleware on all non-auth routes (route-level group), FormRequests kept, Blade escaping kept, no secrets; threat model below. |
| V. Smallest change | No refactors beyond what the framework forces; models stay in `app/` (no move to `App\Models`); views unchanged except Bootstrap 5 markup. |

Post-design re-check: still passes (no new abstractions except the forced `FormBuilder` shim, justified in research R4).

## Threat model (STRIDE, Critical track)

| Threat | Where | Mitigation in this change |
|---|---|---|
| **S**poofing: auth regressions (guest reaches protected page) | route/middleware rewiring | `auth` middleware applied as a route group + per-controller; `AuthGuardTest` ported and extended to ajax 401 and all POST endpoints |
| **S**: stored passwords stop verifying → users locked out / forced weak resets | hashing upgrade | test with a fixed 5.1-era bcrypt hash |
| **T**ampering: CSRF | `VerifyCsrfToken` now framework default | test that POST without token → 419; ajax keeps sending `_token` |
| **T**: issue linked-list corruption | ported ordering code | verbatim port + transactions + linked-list tests |
| **R**epudiation | — | no change (no audit log exists) |
| **I**nfo disclosure: debug pages | `APP_DEBUG` default | `config/app.php` default `false`; error pages unchanged |
| **I**: XSS from shim | `FormBuilder` | all attribute/values escaped with `e()`; unit tests with `<script>` payloads |
| **I**: hard-coded key fallback (T2/T10) | `config/app.php` | removed; app refuses to start without `APP_KEY` |
| **D**oS: login brute force | auth | laravel/ui `ThrottlesLogins` (5 attempts/min) — stricter than before |
| **E**levation: mass assignment | models | `$fillable` unchanged; no `$guarded = []` |
| Supply chain | new packages, CDN | composer.lock committed, `composer audit` clean, Docker images digest-pinned, CDN SRI |
| Accepted (pre-existing) | `GET auth/logout` CSRF-logout; `/home` redirect target missing; no ownership scoping (T3) | recorded in ADR as follow-ups |

## Data safety, backup & rollback

- No schema change. `migrations` table rows stay valid (same migration file names) → an existing DB needs no migrate.
- Backup before deploying anywhere real: `mysqldump --single-transaction --routines scrumwala > backup.sql`; restore with
  `mysql scrumwala < backup.sql`. Integrity checks after upgrade (record counts + linked-list query in quickstart.md).
- Rollback: redeploy the previous commit + previous image (`scrumwala-dev:php7.0`); data is compatible both ways
  (password reset tokens written by the new version are hashed and unusable by 5.1 — users simply request a new link;
  sessions are invalidated in both directions).
- Rehearsal: done in local Docker (no staging exists) — quickstart.md.

## Project Structure

### Documentation (this feature)

```text
specs/001-platform-upgrade/
├── plan.md  research.md  data-model.md  quickstart.md  tasks.md
├── contracts/http-routes.md
└── checklists/requirements.md
```

### Source Code (repository root)

```text
app/
├── Console/Commands/IssuesDeadlineReminder.php   # ported (Inspire removed: framework ships `inspire`)
├── Http/Controllers/{Auth/*,Issues,IssueStatuses,Projects,Sprints,Home}Controller.php
├── Http/Requests/*.php                          # base Request kept
├── Providers/AppServiceProvider.php             # route model bindings + Form alias
├── Support/Html/FormBuilder.php (+ Facades\Form) # NEW shim (research R4)
├── Issue.php Project.php Sprint.php …  Utils.php # models stay in app/
bootstrap/app.php, bootstrap/providers.php       # Laravel 13 bootstrap (replaces Http/Console Kernels)
routes/web.php, routes/console.php               # replaces app/Http/routes.php, Console\Kernel schedule
config/*.php                                     # Laravel 13 defaults + project values
database/seeders/DatabaseSeeder.php, database/factories/*  # seeds/ → seeders/ (non-migration)
docker/php/Dockerfile, docker/db/init/01-test-db.sql, compose.yaml
public/index.php, artisan                        # Laravel 13 versions
resources/views/**                               # Bootstrap 5 markup
tests/Feature/*, tests/Unit/*, tests/TestCase.php
```

**Structure Decision**: single Laravel app, current skeleton layout; app classes keep their namespaces (`App\Issue`…)
to keep the diff reviewable.

## Complexity Tracking

| Violation | Why Needed | Simpler Alternative Rejected Because |
|---|---|---|
| Constitution I (platform) | the feature is the platform upgrade | n/a — documented in ADR 0002 |
| New in-repo `FormBuilder` | illuminate/html is abandoned and incompatible | rewriting ~95 call sites raises regression risk (research R4) |

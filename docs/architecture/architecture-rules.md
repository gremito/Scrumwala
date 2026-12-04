# Architecture rules

Read when: adding/changing controllers, models, routes, migrations, or anything Standard/Critical track.

## Current architecture (as-is, verified 2026-12-03)

Server-rendered monolith, Laravel 13 (`laravel/framework` 13.45), PHP 8.6 runtime (dev/CI image), MySQL-compatible DB
(dev: MariaDB 13.1). Upgraded from Laravel 5.1 / PHP 7.0 by ADR 0002.

```
HTTP → routes/web.php (auth middleware as route groups) → Controllers (app/Http/Controllers)
     → FormRequests (app/Http/Requests) for validation
     → Eloquent models (app/*.php: Project, Sprint, Issue, IssueStatus, IssueType, SprintStatus, User)
     → Blade views (resources/views)
Console: app/Console/Commands/IssuesDeadlineReminder.php (email reminders; scheduled in routes/console.php)
Bootstrap: bootstrap/app.php (middleware, exception rendering) · providers in bootstrap/providers.php
Helpers: app/Utils.php · Form helper: app/Support/Html/FormBuilder.php (`Form::` alias, replaces illuminate/html)
```

Domain: Project 1—n Sprint 1—n Issue. Each project has a `backlog` sprint (machine_name). Issue ordering is a
**doubly linked list** (`issues.sort_prev` / `sort_next`) maintained in `IssuesController` (`store`, `quickAdd`,
`sortorder`, `sprintchange`, `statuschange`). Status lookups go through `IssueStatus::getIdByMachineName()` /
`SprintStatus::getIdByMachineName()` (`todo`, `inprogress`, `complete`, `archive`; `active`, `inactive`, `complete`).

## Rules

1. **Layering**: Controller = HTTP orchestration only. New business logic goes into model methods (existing pattern)
   or, when it spans several models, a plain class under `app/Services/`. Views never query the DB.
2. **Validation**: every write endpoint uses a FormRequest in `app/Http/Requests/`. Do not read raw `Request::all()` into `create()`.
3. **Mass assignment**: keep `$fillable` explicit; never add `user_id`/`status_id` to fillable without an ownership check.
4. **Authorization**: all non-auth routes sit in the `auth` route group in `routes/web.php`. There is currently **no per-user ownership
   check** (any logged-in user can read/modify any project/issue — see Tech debt T3). New code that loads a Project/Issue/Sprint
   by id must not make this worse; adding ownership scoping is a Critical-track change.
5. **Linked-list integrity**: any change touching `sort_prev`/`sort_next` must run inside `DB::transaction()` and have tests
   covering insert at head/middle/tail, move between sprints, and archive (`tests/Feature/IssueOrderingTest.php`). Treat as Critical if it changes data shape.
6. **Migrations**: additive only (new tables/nullable columns). Never edit an existing migration file. Destructive changes
   (drop/rename/type change) = Critical track + backup + rollback plan.
7. **Errors**: use `findOrFail()` (→404) for user-supplied ids; don't leak exceptions (`APP_DEBUG=false` outside local).
8. **Config**: read settings via `config()`/`env()` in `config/*.php` only; never hard-code secrets.
9. **Dependencies**: no new Composer/NPM packages without Standard-track review (license, PHP 8.6 / Laravel 13 compatibility,
   maintenance). Input semantics: `ConvertEmptyStringsToNull`/`TrimStrings` are disabled (bootstrap/app.php) to keep the
   5.1 behaviour — empty form fields arrive as `''`.
10. **API**: there is no JSON API / OpenAPI spec. AJAX endpoints (`issues/*`, `sprints/*`) return HTML/JSON ad hoc; if you add a
    real API, write an OpenAPI 3.1 spec under `docs/api/` first (Spec Kit plan), then add schemathesis.

## Tech debt register (top items; fix via Critical track + ADR)

| ID | Item | Risk |
|---|---|---|
| ~~T1~~ | ~~Laravel 5.1 / PHP 7.0 EOL~~ — **resolved** by ADR 0002 (PHP 8.6 / Laravel 13) | — |
| ~~T2~~ | ~~`MCRYPT_RIJNDAEL_128` + hard-coded fallback key~~ — **resolved** (AES-256-CBC, no fallback) | — |
| T3 | No ownership/tenant scoping on projects/issues/sprints (IDOR for multi-user use) | High (if multi-user) |
| ~~T4~~ | ~~stale `composer.lock`~~ — **resolved** (regenerated, `composer audit` clean) | — |
| ~~T5~~ | ~~CDN JS without SRI~~ — **resolved** (pinned + SRI) | — |
| T6 | Legacy gulp/elixir files and unused Bootstrap 3 Sass/Less trees still in the repo (no longer used; `app.css` hand-maintained) | Low |
| T7 | `config/database.php` default connection hard-coded to `mysql`; tests therefore need a DB for anything beyond routing | Low |
| ~~T8~~ | ~~`ExampleTest` asserted 200 on `/`~~ — **resolved** (asserts the login redirect, owner-approved 2026-12-03) | — |
| ~~T9~~ | ~~Login inputs without programmatic label~~ — **resolved** (auth forms use `for`/`id`) | — |
| T11 | Issue order: two issues added to one sprint in the same second both link to the same predecessor; the plan/board views list issues in DB order, not by the saved links | Medium |
| T12 | Pre-existing UI bugs: issues list Type/Status cells swapped; `/home` redirect target and password-reset target have no route; stored XSS in `issues/edit`, `projects/edit` headings (`{!! !!}`) | Medium |
| T13 | Views query the database directly (`App\Project::find` etc. in Blade) | Low |
| T10 | Secret-like literals in history (`config/app.php` key fallback, `config/services.php` secret) — `.gitleaks-baseline.json` | High if ever used |

Platform upgrade done (ADR 0002, `specs/001-platform-upgrade/`). Next: Laravel Boost / Laravel AI SDK as Standard-track
changes (see `docs/ai/oss-registry.md`, Deferred), then T3. Laravel Rust port in preparation (ADR 0003 proposed,
`specs/003-laravel-rust-migration/`): `rust/` is not production code yet; the rules above apply to the PHP app.

## ADRs

`docs/architecture/adr/NNNN-title.md` (template in `0000-template.md`). Required for Critical-track changes and any
change to these rules.

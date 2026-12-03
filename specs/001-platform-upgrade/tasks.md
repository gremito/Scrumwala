---
description: "Task list for the platform upgrade (PHP 8.6 / Laravel 13)"
---

# Tasks: Platform upgrade to current, supported versions

**Input**: `specs/001-platform-upgrade/` (plan.md, spec.md, research.md, data-model.md, contracts/http-routes.md, quickstart.md)

**Tests**: Required (constitution II, Critical track). Characterization tests are written before the code they cover is
ported; they run on the new platform only (research R1).

## Format: `[ID] [P?] [Story] Description`

## Phase 1: Setup (platform)

- [x] T001 Update dev image to PHP 8.6.0 + Composer 2.11.3, drop mcrypt, in docker/php/Dockerfile; tag `scrumwala-dev:php8.6` in compose.yaml
- [x] T002 Update dev DB to MariaDB 13.1.2, latest stable (digest-pinned) and add test DB init script docker/db/init/01-test-db.sql mounted in compose.yaml
- [x] T003 Replace composer.json with Laravel 13 requirements (research R3) and generate composer.lock via `composer update` inside the container (planned, this task is the plan)
- [x] T004 Add Laravel 13 skeleton entry points: artisan, public/index.php, bootstrap/app.php, bootstrap/providers.php; remove bootstrap/autoload.php, server.php, app/Http/Kernel.php, app/Console/Kernel.php
- [x] T005 Replace config/*.php with Laravel 13 versions carrying project values (AES-256-CBC, no fallback key, env fallbacks for renamed vars, `password_resets` table, file session/cache) in config/
- [x] T006 Update phpunit.xml to PHPUnit 13 schema with `scrumwala_test` database (needs human confirmation — protected file)

## Phase 2: Foundational

- [x] T007 Port routes from app/Http/routes.php to routes/web.php (contracts/http-routes.md), route model bindings in app/Providers/AppServiceProvider.php
- [x] T008 [P] Write unit tests for the form shim in tests/Unit/FormBuilderTest.php (escaping, old input > value > model precedence)
- [x] T009 Implement App\Support\Html\FormBuilder + Form facade alias in app/Support/Html/ (research R4)
- [x] T010 Port base classes: app/Http/Controllers/Controller.php, app/Http/Requests/Request.php, middleware (Authenticate redirect to auth/login + 401 for ajax, guest redirect `/home`) in bootstrap/app.php; delete obsolete providers/Registrar/Bus/Events/Jobs/Inspire
- [x] T011 Port models (`lists`→`pluck`, `$dates` removal keeping accessors) in app/Project.php, app/Sprint.php, app/Issue.php, app/IssueStatus.php, app/SprintStatus.php, app/IssueType.php, app/User.php (data-model.md)
- [x] T012 [P] Add model factories database/factories/*.php and move database/seeds/DatabaseSeeder.php to database/seeders/DatabaseSeeder.php
- [x] T013 New tests/TestCase.php; port tests/AuthGuardTest.php and tests/ExampleTest.php to tests/Feature/ (assertions unchanged)

## Phase 3: User Story 1 — sign-in keeps working (P1) 🎯 MVP

**Independent test**: tests/Feature/AuthTest.php green; Playwright smoke green.

- [x] T014 [US1] Write tests/Feature/AuthTest.php: login ok → /projects, failure keeps email + error, 5.1-era bcrypt hash verifies (data-model.md User.password), register validation + success, logout, reset link email + reset with token (password_resets); CSRF 419 is checked in e2e/tests/smoke.spec.ts (Laravel disables CSRF under PHPUnit)
- [x] T015 [US1] Port app/Http/Controllers/Auth/AuthController.php and PasswordController.php onto laravel/ui traits with old URLs and views; `User::sendPasswordResetNotification` using resources/views/emails/password.blade.php
- [x] T016 [US1] Extend tests/Feature/AuthGuardTest.php: ajax guest → 401, every POST/PATCH endpoint guarded

## Phase 4: User Story 2 — planning/board unchanged (P1)

**Independent test**: tests/Feature/{Project,Issue,IssueOrdering,Sprint}Test.php green.

- [x] T017 [P] [US2] Write tests/Feature/ProjectTest.php: create (Backlog sprint), validation errors, update, show/plan/edit pages render, 404 for unknown id (data-model.md Project.deadline)
- [x] T018 [P] [US2] Write tests/Feature/IssueOrderingTest.php: store/quickAdd append, sortorder, sprintchange, statuschange archive (data-model.md Issue.sort_prev, Issue.sort_next)
- [x] T019 [P] [US2] Write tests/Feature/IssueTest.php: index pagination 15, create/edit/show pages, update + flash, search, issuestatuses JSON (data-model.md Issue.deadline)
- [x] T020 [P] [US2] Write tests/Feature/SprintTest.php: add, activate (deactivates previous), complete ok / not-complete message (data-model.md Sprint.from_date, Sprint.to_date)
- [x] T021 [US2] Port app/Http/Controllers/ProjectsController.php, IssuesController.php (ordering in DB::transaction), IssueStatusesController.php, SprintsController.php, HomeController.php and app/Http/Requests/*.php (ProjectRequest route param `projects`→`project`)
- [x] T022 [US2] Fix view incompatibilities (helpers, paginator links) in resources/views/**

## Phase 5: User Story 3 — deadline reminder (P2)

- [x] T023 [US3] Write tests/Feature/IssuesDeadlineReminderTest.php (Mail fake, subject, filtering, schedule dailyAt 05:30 production)
- [x] T024 [US3] Port app/Console/Commands/IssuesDeadlineReminder.php and schedule in routes/console.php

## Phase 6: User Story 4 — supported platform & front-end (P2)

- [x] T025 [US4] Front-end: Bootstrap 5.3.9, jQuery 4.1.0, jQuery UI 1.14.2 with SRI in resources/views/app.blade.php; migrate Bootstrap 3 markup in resources/views/**; replace `$.trim` in resources/views/projects/plan/js.blade.php
- [x] T026 [US4] Reduce public/css/app.css to the custom styles (Bootstrap now from CDN) and keep resources/assets/sass/app.scss in sync
- [x] T027 [US4] Update CI to the new platform in .github/workflows/ci.yml (nightly.yml has no PHP-version specifics — unchanged) (needs human confirmation — protected), scripts/verify.sh (php -l on 8.6, `php artisan test`)
- [x] T028 [US4] Run `composer audit`, Playwright smoke + axe; record results

## Phase 7: Polish & docs

- [x] T029 [P] Update AGENTS.md §2/§9, .specify/memory/constitution.md principle I, docs/architecture/architecture-rules.md (current architecture, T1/T2/T4/T5/T6 status), README.md, DESIGN.md, docs/ai/oss-registry.md, docs/security/security-policy.md accepted risks, docs/operations/runbooks/local-environment.md
- [x] T030 Run quickstart.md end to end + scripts/verify.sh --e2e --security; data-path rehearsal (old DB → new code)
- [ ] T031 Independent review in a fresh session (`/code-review`, `security-and-hardening`) — handed to the human

## Dependencies

Phase 1 → Phase 2 → (US1, US2, US3 in any order) → US4 front-end/CI → Polish. Inside a story: tests first, then port.

## Parallel opportunities

T008/T012; T017–T020 (separate test files); T029 docs.

## Implementation strategy

MVP = Phases 1–3 (app boots on PHP 8.6/Laravel 13, sign-in works). Then US2 (core data integrity), US3, US4, polish.

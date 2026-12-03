# Feature Specification: Platform upgrade to current, supported versions

**Feature Branch**: `chore/upgrade-laravel-latest`

**Created**: 2026-12-03

**Status**: Draft (Critical track — needs human approval before merge)

**Input**: User description: "Bring every runtime and dependency to the latest stable version while preserving all
existing user-visible behaviour (PHP 7.0 → latest, Laravel 5.1 → latest, all Composer/npm/CDN dependencies, dev DB
image). Prerequisite for adopting laravel/boost and laravel/ai."

## User Scenarios & Testing *(mandatory)*

The upgrade adds no features. Every story below is "the same thing still works", proven by automated tests that run
against the upgraded application.

### User Story 1 - Existing users keep signing in and working (Priority: P1)

A person who already has an account opens the app, is sent to the login page, signs in with their existing password,
and sees their projects. They can sign out, register a new account, and request/complete a password reset.

**Why this priority**: If authentication breaks, nothing else is reachable; stored passwords must remain valid.

**Independent Test**: Seed a user whose password hash was produced by the old platform; sign in through the browser
and via automated HTTP tests.

**Acceptance Scenarios**:

1. **Given** a guest, **When** they open `/` or any protected page, **Then** they are redirected to `/auth/login`.
2. **Given** a user created before the upgrade, **When** they submit correct credentials, **Then** they land on `/projects`.
3. **Given** wrong credentials, **When** they submit the login form, **Then** they stay on the login page with an error
   and the email field keeps its value.
4. **Given** a guest, **When** they register with valid data, **Then** an account is created and they are signed in at `/projects`.
5. **Given** a signed-in user, **When** they open `/auth/logout`, **Then** they are signed out and sent to `/`.
6. **Given** a registered email, **When** a reset is requested at `/password/email` and the emailed link is used,
   **Then** the password is changed and the user can sign in with it.

---

### User Story 2 - Planning and board behaviour is unchanged (Priority: P1)

A signed-in user creates a project (a Backlog sprint is created automatically), adds issues (full form and quick-add),
edits issues, adds and activates sprints, moves issues between sprints and statuses by drag and drop, reorders issues,
archives issues, completes sprints and searches issues.

**Why this priority**: Issue order and sprint state must never be corrupted (core product promise).

**Independent Test**: Feature tests that call each endpoint and assert the resulting database state, including the
issue ordering chain; plus a browser smoke test of the main flow.

**Acceptance Scenarios**:

1. **Given** a new project, **When** it is saved, **Then** exactly one Backlog sprint (inactive) exists for it.
2. **Given** a backlog with issues A, B, **When** issue C is added, **Then** order is A→B→C (C after the latest).
3. **Given** issues A→B→C in one sprint, **When** C is moved between A and B, **Then** order is A→C→B with consistent
   previous/next links.
4. **Given** issues A→B→C, **When** B is moved to another sprint between X and Y, **Then** the old sprint reads A→C and
   the new sprint X→B→Y.
5. **Given** issues A→B→C, **When** B is archived, **Then** A→C remains and B has no neighbours.
6. **Given** a sprint whose issues are all complete or archived, **When** it is completed, **Then** its status is
   complete; otherwise the user gets the existing "All issues in the sprint should be complete…" message.
7. **Given** issues titled "Login bug" and "Other", **When** the user searches "Login", **Then** only "Login bug" is listed.
8. **Given** invalid input (e.g. project name shorter than 3 characters, duplicate slug), **When** submitted, **Then**
   the same validation errors as before are shown and nothing is saved.

---

### User Story 3 - Deadline reminder email keeps running (Priority: P2)

Once a day in production, the owner receives one email listing open issues whose deadline is within 24 hours.

**Why this priority**: Background job; failure is silent, so it needs an automated check.

**Independent Test**: Run the reminder command with a fake mailer and assert one message with the right subject and
the right issues; assert it is still scheduled daily at 05:30 in production.

**Acceptance Scenarios**:

1. **Given** two open issues due within 24 h and one complete issue due within 24 h, **When** the reminder runs,
   **Then** exactly one email is sent with subject "Daily report: 2 issues with deadlines within a day".
2. **Given** no qualifying issues, **When** the reminder runs, **Then** no email is sent.

---

### User Story 4 - Maintainers work on a supported platform (Priority: P2)

Developers and agents run the app, tests and quality gates on current, security-supported runtime and library versions,
with no PHP 7.0-only workarounds, and can afterwards install current Laravel ecosystem packages (e.g. AI tooling).

**Why this priority**: Removes the EOL/security risk (tech debt T1, T2, T4, T5, T6) and unblocks the AI work.

**Independent Test**: `scripts/verify.sh --e2e --security` and CI run green on the new platform; dependency audit
reports no known vulnerabilities; front-end libraries load with integrity checks.

**Acceptance Scenarios**:

1. **Given** a fresh clone, **When** the documented setup commands are run, **Then** the app starts and all tests pass.
2. **Given** the upgraded lock file, **When** a dependency audit runs, **Then** no known advisories are reported.
3. **Given** any page, **When** it loads third-party scripts/styles from a CDN, **Then** each has a subresource
   integrity hash.

### Edge Cases

- Sessions/remember-me cookies issued before the upgrade cannot be decrypted after the cipher change: the user must be
  treated as a guest (redirect to login), never shown an error page.
- Records with empty/NULL deadlines, `from_date`, `to_date` must render and edit exactly as before (no "1970" dates).
- Pagination on the issues list keeps 15 per page.
- Ajax endpoints called by a guest still get 401 (ajax) / redirect (non-ajax).
- Existing databases already migrated by the old platform must be recognised as fully migrated (no migration re-runs).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: All existing URLs and HTTP methods MUST keep working with the same responses (status, redirect targets,
  validation messages, JSON/plain-text bodies of the Ajax endpoints).
- **FR-002**: Passwords stored before the upgrade MUST remain valid without a reset.
- **FR-003**: Issue ordering (previous/next links) MUST give identical results to the current behaviour for add,
  reorder, sprint move and archive; multi-row ordering updates MUST be atomic.
- **FR-004**: The database schema MUST NOT change destructively; existing migration files MUST NOT be edited;
  previously migrated databases MUST need no action.
- **FR-005**: The deadline reminder MUST send the same email on the same schedule.
- **FR-006**: Forms MUST keep re-populating old input and model values after validation errors, and keep CSRF protection.
- **FR-007**: Authentication guarding MUST be at least as strict as today (no page newly reachable by guests).
- **FR-008**: The visual layout MUST remain recognisably the same (same pages, navigation, panels, buttons); minor
  spacing/typography differences caused by the newer UI toolkit are acceptable.
- **FR-009**: Every runtime and dependency MUST be on its latest stable release as of 2026-12-03, unless a documented
  reason requires an earlier one (recorded in the ADR / `docs/ai/oss-registry.md`).
- **FR-010**: Encryption MUST use a currently supported cipher; no hard-coded fallback key.
- **FR-011**: Third-party front-end assets MUST be version-pinned with integrity hashes.

### Key Entities

- **User, Project, Sprint, Issue, IssueStatus, SprintStatus, IssueType**: unchanged; Issue keeps its previous/next
  ordering links.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios above are covered by automated tests that pass on the upgraded platform.
- **SC-002**: A user created before the upgrade can sign in on the first attempt with the same password.
- **SC-003**: 0 known security advisories reported for the locked dependencies.
- **SC-004**: 0 runtime or library components remain on an end-of-life version.
- **SC-005**: Browser smoke + accessibility checks pass with no new critical accessibility violations.

## Assumptions

- No production deployment exists (`docs/operations/deployment-policy.md`); the upgrade is validated in the local
  Docker/CI environment only. Invalidating existing sessions is acceptable.
"Latest" means latest stable release (no RC/beta) as of 2026-12-03, including the dev database image.
- Characterization tests for current behaviour are written against the code as it is (the old platform cannot run the
  new test framework); the existing code paths are ported unchanged in logic, so tests encode today's behaviour.
- Pre-existing failing test `tests/ExampleTest.php` (T8): owner decided (2026-12-03) to assert the login redirect.
- Ownership/tenant scoping (T3) is out of scope.
- The front-end toolkit major upgrade is limited to class/markup migration needed to keep the same look; no redesign.

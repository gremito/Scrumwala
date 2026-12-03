# Testing & QA policy

Read when: writing/changing tests, doing QA, or judging whether something is "done".

## Test layers (what exists, what it's for)

| Layer | Tool | Location | Runs | Status |
|---|---|---|---|---|
| Unit | PHPUnit 13 | `tests/Unit/` | `php artisan test`, `scripts/verify.sh`, CI `test` | `FormBuilderTest` (form helper markup/escaping) |
| HTTP + DB (feature) | PHPUnit 13 + Laravel testing, `RefreshDatabase` on MariaDB database `scrumwala_test` | `tests/Feature/` (helpers: `BuildsBoards` trait, `database/factories/`) | same | auth, guard, projects, issues, issue ordering (linked list), sprints, deadline reminder; `ExampleTest` now asserts the login redirect (T8 resolved) |
| E2E smoke (desktop + mobile viewport) | Playwright 1.65.2 | `e2e/tests/` | `scripts/verify.sh --e2e`, CI `e2e` | 5 scenarios × 2 projects (incl. CSRF 419, plan drag & drop + no JS errors) |
| Accessibility | axe-core 4.14 via `@axe-core/playwright` | `e2e/tests/smoke.spec.ts` | with E2E | gate on *new* critical violations; no known exceptions (T9 fixed) |
| Secrets / SAST / deps | gitleaks, semgrep, composer audit, trivy | CI `secrets`, `sast`, `dependency-audit`, nightly | CI | see security-policy.md |
| Exploratory (AI-assisted) | Playwright MCP | not committed; evidence in PR | on demand | **never counts as a passing test** |
| Contract/API, load, visual regression, cross-browser, mobile device, LLM eval | — | — | — | N/A or deferred (no API spec, no SLA, no hosting, no LLM features); revisit when those exist |

## Rules

1. **TDD** for every behaviour change and bug fix: write the failing test, see it fail for the right reason, then fix.
   Exempt: copy/CSS-only changes (need screenshots instead), docs, config with no behaviour.
2. Cover **happy path, validation errors, boundaries** (e.g. `issue_prefix` 3/10 chars, alpha only; deadlines on day
   boundaries; empty sprint; first/last issue in the linked list) and **authorization** (guest redirect, and once T3 is
   fixed, other-user access → 403/404).
3. Never delete, skip (`markTestSkipped`), or loosen an existing assertion to get green. If a test is wrong, say why
   and get human approval (the guard hook asks). `tests/ExampleTest.php` (T8) was changed to assert the real behaviour (redirect to login) with owner approval.
4. Regression: every fixed bug gets a test named after the behaviour, not the ticket.
5. Test data: create it inside the test (model factories in `database/factories`, or the real endpoints). Never depend on
   data left by another test; E2E uses unique per-run names. No production data in tests or fixtures.
6. Coverage target: no global % gate (legacy code, no coverage driver in the dev image). Instead: changed lines in
   `app/` must be exercised by a test; risk-critical areas — auth, `IssuesController` ordering, sprint activation/completion —
   get explicit test lists in their spec.
7. Flaky tests: CI retries Playwright once and reports "flaky"; a flaky test gets an issue and a fix within the sprint —
   it is not silently retried forever or deleted. No `sleep`; wait on UI state.
8. Evidence: PHPUnit JUnit (`test-results/phpunit-junit.xml`), Playwright HTML report + traces/screenshots on failure
   (`test-results/`), uploaded as CI artifacts (7–14 days). Paste command output in the PR.

## QA policy (acceptance)

- Acceptance = every acceptance criterion in `spec.md` mapped to a test or a recorded manual/exploratory check.
- Exploratory QA (UI work): with the stack up, use Playwright MCP to walk the changed flows at desktop and 360px width,
  check keyboard focus order and visible errors; save screenshots to the PR. Findings become tests or issues.
- Accessibility: WCAG 2.1 AA for new/changed UI (DESIGN.md). Remove an id from `KNOWN_CRITICAL` when fixed.
- Performance: no SLA; watch for N+1 queries (e.g. `IssuesController@index` loads project/status/type per row) when
  touching list pages.
- Browsers: Chromium desktop + mobile viewport in CI. Firefox/WebKit: add projects to `e2e/playwright.config.ts` when needed.
- Bugs: GitHub issue with steps, expected vs actual, environment (`docker compose` image tag), evidence.

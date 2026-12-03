# 0002. Upgrade the platform to PHP 8.6 / Laravel 13 in one restructuring step

- Status: proposed (accepted on human approval of the PR)
- Date: 2026-12-03
- Deciders: repository owner (approval pending); prepared by Claude Code
- Track: Critical

## Context
Scrumwala ran on PHP 7.0 (EOL 2019) and Laravel 5.1 (EOL 2018) with an abandoned form package, an `mcrypt` cipher and
2015-era locked dependencies (tech debt T1, T2, T4, T5, T6). Nothing modern (security fixes, Laravel Boost, Laravel AI
SDK) can be installed. Spec: `specs/001-platform-upgrade/spec.md`; plan with threat model and rollback:
`specs/001-platform-upgrade/plan.md`.

## Decision
We upgrade directly to the latest stable releases as of 2026-12-03 — PHP 8.6.0, Laravel 13.45, PHPUnit 13, MariaDB
13.1.2 (dev/CI), Bootstrap 5.3.9, jQuery 4.1.0, jQuery UI 1.14.2 — by moving the app onto the Laravel 13 skeleton
layout and porting every class with unchanged logic. Behaviour is pinned by new characterization feature tests on the
target platform plus the existing Playwright smoke suite. `illuminate/html` is replaced by a minimal in-repo
`FormBuilder` with the same API; authentication uses the official `laravel/ui` traits behind the old URLs. Encryption
switches to AES-256-CBC with no fallback key. Constitution principle I and AGENTS.md §2 are updated to the new platform
in the same PR.

## Alternatives considered
| Option | Pros | Cons | Why not |
|---|---|---|---|
| Stepwise 5.1→5.5→6→…→13 | Each step small; follows upgrade guides | 8 throw-away images/locks; old test stack cannot run new tests | Cost ≫ benefit for ~2.6k LOC |
| Laravel Shift | Automated | Paid, sends code to an external service | Needs separate human approval; not necessary at this size |
| Stop at Laravel 12 / PHP 8.4 | Longer-tested combination | Not "latest"; laravel/ai requires ≥12 anyway | Owner asked for latest |
| spatie/laravel-html | Maintained package | Different API → rewrite all form calls | Higher regression risk |
| Bootstrap 3.4.1 only | No markup changes | Bootstrap 3 is EOL | Owner asked for latest |

## Compatibility decisions made during implementation
- `ConvertEmptyStringsToNull` and `TrimStrings` (global since Laravel 5.4) are removed in `bootstrap/app.php`: with them,
  empty optional fields became `null`, which broke `issues.description` (NOT NULL, default `''`) and
  `sometimes|date_format` deadlines. Characterization tests reproduced both before the fix.
- MySQL connection keeps the 2015 schema charset (`utf8`/`utf8_unicode_ci`) and `strict => null` (server `sql_mode`),
  exactly what 5.1 did; Laravel 13's `utf8mb4` + strict defaults would change schema/behaviour.
- Carbon 3 is strictly typed: the date mutators use `setTime(23, 55, 55)` instead of string property writes.
- Query builder `get()` returns a Collection: the deadline reminder converts to an array so an empty result still
  sends no mail (regression caught by test).
- A missing/invalid CSRF token now returns **419** instead of 5.1's 500 error page (better; covered by E2E).
- Auth URLs, views, messages (`resources/lang`) and redirect targets are unchanged; login is now throttled
  (laravel/ui `ThrottlesLogins`).
- Bootstrap 5 markup migration plus a few compatibility rules in `public/css/app.css` (`.form-inline`, relative columns,
  no link underline) keep the Bootstrap 3 look; the login/register/reset labels are now bound to their inputs (T9).

## Consequences
- Positive: supported, patched platform; `composer audit` clean; CDN assets with SRI; laravel/boost and laravel/ai become installable.
- Negative: all sessions and remember-me cookies are invalidated (cipher/key change); `.env` needs a new `APP_KEY`
  (`php artisan key:generate`); password-reset links issued before the upgrade stop working; small visual differences
  from Bootstrap 5.
- Kept pre-existing issues (follow-ups): `GET auth/logout` (logout CSRF), `/home` redirect for signed-in guests-only
  pages and after password reset, no ownership scoping (T3), `ExampleTest` (T8), unused legacy Sass/Less trees (T6
  remainder). Found while writing characterization tests (recorded as T11–T13 in architecture-rules.md, not fixed here
  because they change behaviour): same-second issue creation corrupts the linked list; plan/board views ignore the
  saved order; issues list Type/Status cells swapped; stored XSS via `{!! !!}` in the issue/project edit headings;
  the reminder reads `env()` at runtime (breaks with `config:cache`).
- Rollback: redeploy the previous commit and `scrumwala-dev:php7.0` image; schema is unchanged so data works both ways.

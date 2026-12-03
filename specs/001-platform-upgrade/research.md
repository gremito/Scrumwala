# Research: Platform upgrade

All versions checked on 2026-12-03 against Packagist, Docker Hub and the npm registry.

## R1. Upgrade strategy

- **Decision**: Direct jump 5.1 → 13 by restructuring the app onto the current Laravel skeleton layout
  (`bootstrap/app.php`, `routes/web.php`, `routes/console.php`) and porting each class with **unchanged logic**.
- **Rationale**: ~2.6k lines of PHP, 10 controllers/models, no packages besides forms. Stepping 5.1→5.5→6→…→13 means
  eight intermediate Docker images and lock files that would never ship; each step would need its own green test suite,
  but the old test stack (PHPUnit 4, PHP 7.0) cannot run the new tests. Characterization tests are written once,
  against the target platform, and encode today's behaviour read from the code (see spec Assumptions).
- **Alternatives**: stepwise upgrade (recommended in architecture-rules for larger apps; rejected as cost ≫ benefit at
  this size); Laravel Shift (paid external service, would send code out — needs human approval).

## R2. Runtime versions

| Component | From | To | Notes |
|---|---|---|---|
| PHP (Docker image) | 7.0.33 | **8.6.0** (`php:8.6.0-apache`, digest-pinned) | Latest stable (released 2026-11-25). Laravel 13 requires `^8.3`. Fallback if a vendor package breaks on 8.6: `8.5.13`. |
| ext | mcrypt, pdo_mysql, zip | pdo_mysql, zip, (opcache built-in) | mcrypt removed (T2). |
| Composer | 2.2 LTS (last for PHP 7.0) | **2.11.3** (already used for `composer audit`) | |
| Dev DB | MariaDB 10.11 | **MariaDB 13.1.2** (latest stable; `latest` tag) | Owner asked for the latest release. 13.x is a short-term line — a production deployment (none exists) may prefer 12.3 LTS; the app uses no 13-specific features, so both work. |

## R3. Composer dependencies

| Package | From | To | Decision |
|---|---|---|---|
| laravel/framework | 5.1.1 | ^13.45 | target |
| illuminate/html | 5.0 (abandoned) | removed | replaced by in-repo `App\Support\Html\FormBuilder` (R4) |
| laravel/ui | — | ^4.6.3 | official package providing the trait-based auth controllers that replaced 5.1's `AuthenticatesAndRegistersUsers`/`ResetsPasswords` (R5) |
| doctrine/dbal | ~2.5 | removed | Laravel ≥11 changes columns natively |
| guzzlehttp/guzzle | ~5.0 | ^7 via framework | not used directly by app code; comes with the framework HTTP client (Guzzle 8.x where the framework allows) |
| fzaninotto/faker | ~1.4 (abandoned) | fakerphp/faker ^1.24 (dev) | factories in tests |
| phpunit/phpunit | ~4.0 | ^13.4 (dev) | |
| phpspec/phpspec | ~2.1 | removed | no specs exist (`phpspec.yml` only) |
| mockery/mockery, nunomaduro/collision, laravel/pint, laravel/tinker | — | latest (dev / tinker prod) | skeleton defaults; pint gives the project a formatter for the first time (not enforced in CI in this change) |

## R4. Forms (`Form::` / `Html::`)

- **Decision**: small in-repo `FormBuilder` implementing only the methods the views use (`open`, `model`, `close`,
  `label`, `text`, `input`, `textarea`, `select`, `submit`, `hidden`, `token`), registered as the `Form` alias. Value
  precedence identical to illuminate/html: old input → explicit value → bound model attribute. Output is escaped with `e()`.
- **Rationale**: keeps ~95 call sites in 25 views unchanged; zero new dependency; ~150 lines with unit tests.
- **Alternatives**: `spatie/laravel-html` (different fluent API → rewrite every call site); hand-writing HTML in all views
  (largest diff, highest regression risk); unmaintained forks of laravelcollective/html (supply-chain risk).

## R5. Authentication

- **Decision**: `laravel/ui` traits (`AuthenticatesUsers`, `RegistersUsers`, `SendsPasswordResetEmails`,
  `ResetsPasswords`) in `Auth\AuthController` / `Auth\PasswordController`, explicit routes reproducing the 5.1 implicit
  controller URLs: `GET|POST auth/login`, `GET auth/logout`, `GET|POST auth/register`, `GET|POST password/email`,
  `GET password/reset/{token}`, `POST password/reset`. Existing views stay (`auth.login`, `auth.register`,
  `auth.password`, `auth.reset`). Reset mail keeps the existing `emails.password` plain view via
  `User::sendPasswordResetNotification`.
- **Kept behaviour (intentionally)**: `GET auth/logout` (CSRF-able logout — pre-existing, low impact; follow-up), guest
  middleware redirecting signed-in users to `/home` (route does not exist — pre-existing bug; follow-up), registration
  password `min:6`.
- **Token storage**: `config/auth.php` `passwords.users.table = password_resets` (existing table; tokens are now hashed).
- **Hashes**: bcrypt hashes from 5.1 (`$2y$10$`) verify with Laravel 13's bcrypt hasher; rehash-on-login upgrades cost
  transparently. Covered by a test with a fixed 5.1-era hash.

## R6. Encryption & sessions

- **Decision**: `AES-256-CBC` with a `base64:` 32-byte `APP_KEY`; no fallback key in config (T2/T10).
- **Consequence**: cookies/sessions from the old cipher cannot be decrypted → Laravel treats them as absent → guest
  (edge case in spec). Session/cache defaults stay `file`, queue `sync` (no new tables).
- **Env names**: Laravel 13 renamed `CACHE_DRIVER`→`CACHE_STORE`, `QUEUE_DRIVER`→`QUEUE_CONNECTION`,
  `MAIL_DRIVER`→`MAIL_MAILER`, `SITE_URL`→`APP_URL`. Config reads the new name and falls back to the old one so existing
  `.env` files keep working; `.env.example` update needs a human (agent permission denies reading it).

## R7. Tests

- PHPUnit 13 + Laravel testing helpers; `RefreshDatabase` against a dedicated **MariaDB** database `scrumwala_test`
  (created by `docker/db/init/01-test-db.sql`), not SQLite, so tests run on the same engine as the app.
- `ExampleTest` (T8): kept unchanged during the port; afterwards the owner approved changing it to assert the login redirect.
- Playwright 1.65.2 / axe 4.14.1 are already latest; the existing smoke suite is the browser-level check.

## R8. Front-end

| Library | From | To |
|---|---|---|
| jQuery | 2.1.3 | **4.1.0** — `$.trim` removed → `String.prototype.trim` |
| jQuery UI | 1.11.4 | **1.14.2** (supports jQuery 4) |
| Bootstrap | 3.3.1 (CSS compiled into `public/css/app.css`) | **5.3.9** (CDN CSS+bundle JS) |

- All from cdnjs/jsDelivr with exact versions + SRI `integrity` + `crossorigin` (T5).
- Bootstrap 3 → 5 markup migration only (panel→card, `col-md-offset-*`→`offset-md-*`, `pull-*`→`float-*`, navbar,
  `data-toggle`→`data-bs-toggle`, `btn-default`→`btn-outline-secondary`, `sr-only`→`visually-hidden`, glyphicon→text,
  `form-group`→`mb-3`, `label`→`badge`). `public/css/app.css` becomes only the custom styles from `app.scss`.
  The legacy `resources/assets/sass/bootstrap/` and `resources/assets/less/` trees are on the AGENTS.md "do not edit"
  list, so they are left in place (now unused) and their removal is a follow-up for the owner (T6).

# Quickstart: validate the upgraded platform

Prerequisites: Docker (compose v2), Node ≥ 22 for e2e. `.env` must contain a Laravel 13 key
(`APP_KEY=base64:…`): run `docker compose run --rm -T app php artisan key:generate` once after the upgrade
(this rotates the key; sessions are invalidated anyway by the cipher change).

```bash
docker compose build                                   # php:8.6 image
docker compose down && docker compose up -d --wait     # MariaDB 13.1, creates scrumwala_test via init script
docker compose run --rm -T app composer install --no-interaction --prefer-dist
docker compose exec -T app php artisan migrate --force
docker compose run --rm -T app php artisan test        # PHPUnit 13 (expect only ExampleTest/T8 to fail)
(cd e2e && npx playwright test)                        # browser smoke + a11y
scripts/verify.sh --e2e --security                     # full local gate
```

Expected:
- `php -v` in the container reports 8.6.x; `php artisan --version` reports Laravel Framework 13.x.
- All feature tests pass except `ExampleTest` (pre-existing T8).
- Playwright: 6 passed (3 tests × 2 projects).
- `composer audit`: no advisories.

Rehearsal of the data path (old DB → new code): start the old image on `master`, migrate, register a user and create a
project with issues; switch to this branch, rebuild (keep DB container running), and sign in with the same password;
run the integrity queries from [data-model.md](data-model.md).

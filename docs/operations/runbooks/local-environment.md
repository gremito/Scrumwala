# Runbook: local Docker environment

| Task | Command |
|---|---|
| First setup | `scripts/setup-ai.sh` (idempotent) |
| Start app | `docker compose up -d --wait` → http://127.0.0.1:8080 |
| Migrate | `docker compose exec -T app php artisan migrate --force` |
| Tests | `docker compose run --rm -T app php artisan test` (PHPUnit 13, database `scrumwala_test`) or `scripts/verify.sh` |
| Logs | `docker compose logs app` · app log: `storage/logs/laravel-YYYY-MM-DD.log` |
| Shell | `docker compose exec app bash` |
| Stop (keep nothing — DB is tmpfs) | `docker compose down` |
| Rebuild image | `docker compose build --no-cache` |

The DB runs on tmpfs: every `docker compose down`/restart starts with an empty database → re-run migrations.

## Common failures

| Symptom | Cause | Fix |
|---|---|---|
| HTTP 500, log: `Unsupported cipher or incorrect key length` | `APP_KEY` from the Laravel 5.1 era (not `base64:` 32 bytes) | `docker compose run --rm -T app php artisan key:generate` (sessions are invalidated) |
| `Key of size 12 not supported` | `APP_KEY` injected via environment overrides `.env` | don't add `env_file`/`APP_KEY` to compose; recreate containers |
| `composer install` rejects package name | Composer 2 needs lowercase names | already fixed in `composer.json` |
| Tests fail with `Unknown database 'scrumwala_test'` | DB container created before `docker/db/init/` existed | `docker compose up -d --force-recreate db` (DB is tmpfs anyway) |
| Port 8080 busy (parallel worktrees) | another stack running | `COMPOSE_PROJECT_NAME=sw-x docker compose ...` and change the host port locally |
| Running `php artisan` on the host behaves differently | host PHP/extensions differ from the image (PHP 8.6 + mbstring, pdo_mysql, zip) | always run PHP inside the container |

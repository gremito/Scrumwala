# Runbook: local Docker environment

| Task | Command |
|---|---|
| First setup | `scripts/setup-ai.sh` (idempotent) |
| Start app | `docker compose up -d --wait` → http://127.0.0.1:8080 |
| Migrate | `docker compose exec -T app php artisan migrate --force` |
| Tests | `docker compose run --rm -T app vendor/bin/phpunit` or `scripts/verify.sh` |
| Logs | `docker compose logs app` · app log: `storage/logs/laravel-YYYY-MM-DD.log` |
| Shell | `docker compose exec app bash` |
| Stop (keep nothing — DB is tmpfs) | `docker compose down` |
| Rebuild image | `docker compose build --no-cache` |

The DB runs on tmpfs: every `docker compose down`/restart starts with an empty database → re-run migrations.

## Common failures

| Symptom | Cause | Fix |
|---|---|---|
| HTTP 500, log: `No supported encrypter found` | image without ext-mcrypt or wrong APP_KEY length | use the compose image; `docker compose run --rm -T app php artisan key:generate` |
| `Key of size 12 not supported` | `APP_KEY` injected via environment overrides `.env` | don't add `env_file`/`APP_KEY` to compose; recreate containers |
| `composer install` rejects package name | Composer 2 needs lowercase names | already fixed in `composer.json` |
| Lock-file "not up to date" warning | pre-existing drift (T4) | ignore until the upgrade; don't run `composer update` ad hoc |
| Port 8080 busy (parallel worktrees) | another stack running | `COMPOSE_PROJECT_NAME=sw-x docker compose ...` and change the host port locally |
| Running `php artisan` on the host fails | host PHP is 8.5 | always run PHP inside the container |

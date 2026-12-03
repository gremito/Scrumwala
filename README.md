### Scrumwala
Your very own Scrum/Agile web app built with Laravel

### Features
* Create and manage projects with plan and work views
* Group issues in a project into sprints
* Set deadlines for issues, active sprints and projects
* Get reminders via email listing issues nearing deadline
* Responsive UI, *thanks to Bootstrap*

### Screenshots

*Project: Plan View*
![alt tag](https://raw.githubusercontent.com/modestkdr/Scrumwala/master/screenshots/project-plan-view.png)


*Project: Work View*
![alt tag](https://raw.githubusercontent.com/modestkdr/Scrumwala/master/screenshots/project-show-view.png)

### Install Instructions
To install Scrumwala you can clone the repository:

```
$ git clone https://github.com/modestkdr/scrumwala.git.
```


Next, enter the project's root directory and install the project dependencies:

```
$ composer install
```

Next, configure your .env file (root directory) and database (config/database.php). Subsequently, create the database and then run the migrations:

```
$ php artisan migrate
```

### Development (Docker — recommended)
Scrumwala runs on PHP 8.6 + Laravel 13 (ADR 0002). Development and tests run in Docker so everyone uses the same
runtime and MariaDB:

```
$ scripts/setup-ai.sh            # .env, image, composer install, app key, agent tooling (idempotent)
$ docker compose up -d --wait    # http://127.0.0.1:8080
$ docker compose exec -T app php artisan migrate --force
$ docker compose run --rm -T app php artisan test   # PHPUnit 13 (scrumwala_test database)
$ scripts/verify.sh              # lint + tests + secret scan (same as CI)
```

Upgrading an existing checkout from the Laravel 5.1 version: the encryption key format changed, so run
`docker compose run --rm -T app php artisan key:generate` once (everyone has to log in again).

AI features (`laravel/ai`): set the key of the provider you use (`OPENAI_API_KEY`, `ANTHROPIC_API_KEY` or
`GEMINI_API_KEY`) and optionally `AI_DEFAULT_PROVIDER` in your local `.env` (see `.env.example`). Tests never need a
key — they use `Agent::fake()`. Coding agents get the Laravel Boost MCP server from `.mcp.json`; it runs inside the
`app` container, so start Docker first.

User guide (Japanese, with screenshots): [docs/wiki](docs/wiki/README.md) ·
Contributor and AI-agent rules: [AGENTS.md](AGENTS.md) · UI rules: [DESIGN.md](DESIGN.md) ·
environment details: [docs/ai/environment.md](docs/ai/environment.md).

### License
Scrumwala is licensed under the MIT license. If you find something wrong with the code or think it could be improved, I welcome you to create an <a href="https://github.com/modestkdr/scrumwala/issues">issue</a> or submit a pull request!

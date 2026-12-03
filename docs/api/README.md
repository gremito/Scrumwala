# API specifications

There is no JSON API today: the app is server-rendered, with ad-hoc AJAX endpoints under `issues/*` and `sprints/*`
(see `app/Http/routes.php`). Before adding a real API, write its OpenAPI 3.1 spec here first (Spec Kit plan), then add
contract tests (schemathesis) — see `docs/architecture/architecture-rules.md` rule 10.

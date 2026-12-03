# HTTP contract to preserve (Laravel 5.1 behaviour)

All routes except auth/password require a signed-in user: non-ajax guests → `302 /auth/login`, ajax guests → `401`.

| Method | URI | Handler | Response |
|---|---|---|---|
| GET | `/` | closure | 302 → `auth/login` |
| GET | `auth/login` | AuthController (guest) | login view |
| POST | `auth/login` | AuthController | 302 → `/projects`; failure 302 back with `email` error + old email |
| GET | `auth/logout` | AuthController | 302 → `/` |
| GET/POST | `auth/register` | AuthController (guest) | view / 302 → `/projects` (name req max255, email unique, password confirmed min6) |
| GET/POST | `password/email` | PasswordController (guest) | view / 302 back with `status` |
| GET | `password/reset/{token}` | PasswordController | reset view |
| POST | `password/reset` | PasswordController | 302 → `/projects` on success |
| GET | `projects`, `projects/create`, `projects/{id}`, `projects/{id}/edit`, `projects/{id}/plan` | ProjectsController | views; unknown id → 404 |
| POST | `projects` | store | 302 → `projects` (creates Backlog sprint) |
| PUT/PATCH | `projects/{id}` | update | 302 → `projects` |
| DELETE | `projects/{id}` | destroy | empty 200 (no-op, kept) |
| GET | `issues`, `issues/create`, `issues/{id}`, `issues/{id}/edit`, `issues/search?query=` | IssuesController | views (index paginated by 15) |
| POST | `issues` | store | 302 → `projects/{project_id}` |
| PUT/PATCH | `issues/{id}` | update | 302 → `projects/{project_id}`, flash `issueUpdate` |
| POST | `issues/quickAdd` | quickAdd | 302 back |
| POST | `issues/statuschange` | statuschange | text/plain message |
| POST | `issues/sprintchange` | sprintchange | text/plain message |
| POST | `issues/sortorder` | sortorder | text/plain message |
| GET | `issuestatuses` | IssueStatusesController@index | JSON array of statuses |
| POST | `sprints/add` | add | 302 back, flash `sprintadded` |
| PATCH | `sprints/activate` | activate | 302 back |
| POST | `sprints/complete` | complete | JSON `{message, status, sprintMachineName?}` |
| * | other `issuestatuses`/`sprints` resource actions | — | methods not defined on controllers (5.1: error); kept unregistered-equivalent (404/405/500 not relied upon) |

Console: `php artisan issuesDeadlineReminder` — scheduled `dailyAt('05:30')` in `production` only.

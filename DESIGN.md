# DESIGN.md — Scrumwala UI design system

Source of truth for UI decisions. It documents the **existing** design (Bootstrap 3 + a small custom layer).
Read this before touching anything under `resources/views/` or `resources/assets/`.

## Stack and assets

| Item | Value | Where |
|---|---|---|
| CSS framework | Bootstrap 3 (Sass port) | `resources/assets/sass/bootstrap/` (vendored, do not edit) |
| Custom styles (source) | `resources/assets/sass/app.scss` | compiled output is committed at `public/css/app.css` |
| JS | jQuery 2.1.3, jQuery UI 1.11.4 (drag & drop sort), Bootstrap 3.3.1 JS — loaded from CDNs in `resources/views/app.blade.php` | page scripts in `resources/views/**/js.blade.php`, `public/js/main.js` |
| Templates | Blade + `illuminate/html` Form helpers | `resources/views/` |
| Font | Roboto 300/400 (Google Fonts) | `app.blade.php` |

The Sass build (`gulpfile.js`, gulp 3 + laravel-elixir) **does not run on current Node**. Until the asset
pipeline is migrated (see `docs/architecture/architecture-rules.md` → Tech debt), make small CSS changes in
**both** `app.scss` and `public/css/app.css`, and say so in the PR. `resources/assets/less/` is unused legacy.

## Tokens (current values — reuse, don't invent)

| Token | Value | Use |
|---|---|---|
| link | `#2185C5` (hover `#7C6289`) | anchors |
| project title | `#DE6262` | project names |
| status: todo | `#63A69F` | `.todo`, `.todo-text` |
| status: in progress | `#F2836B` | `.inprogress`, `.inprogress-text` |
| status: complete | `#3E454C` | `.complete`, `.complete-text` |
| muted date | `#7C7C7C` | `.date-created-at` |
| group heading | `#606060`, uppercase | `.group-heading` |
| body weight | 300 | body, labels |

Spacing, grid, breakpoints, buttons, forms, alerts: **Bootstrap 3 defaults** (`container-fluid`, `col-*`, `btn btn-primary`,
`form-control`, `alert alert-*`). Do not introduce a second CSS framework or utility library.

## Components / patterns

- Layout: `app.blade.php` sections `header`, `notifications`, `content`, `footer`; global nav in `nav/global/top.blade.php`.
- Forms: shared partials `*/form.blade.php`; validation errors via `errors/list.blade.php`.
- Plan view (`projects/plan*.blade.php`): sprints as panels, issues as sortable list items (jQuery UI sortable → `POST issues/sortorder`, `issues/sprintchange`).
- Work view (`projects/show*.blade.php`): status columns todo / in progress / complete.

## Rules for changes

1. Responsive: every screen must remain usable at 360px width (Bootstrap grid; no fixed widths).
2. Accessibility (target WCAG 2.1 AA for new/changed UI): labels bound to inputs (`Form::label` + matching name), sufficient
   contrast (note: `#63A69F`/`#F2836B` on white fail AA for small text — use them for backgrounds/badges with dark/white bold text,
   not for body text), keyboard-operable controls (drag-and-drop needs a non-drag alternative when touched), visible focus.
3. Output escaping: use `{{ }}`; `{!! !!}` only for `Form::`/`HTML::` helpers, never for user data.
4. New third-party JS/CSS: avoid. If unavoidable, pin version and add SRI `integrity` + `crossorigin`.
5. UI copy is English (existing). Keep tone short and imperative.

## Verification

- Exploratory: Playwright MCP against `http://127.0.0.1:8080` (see `docs/qa/testing-policy.md`).
- Evidence for UI PRs: before/after screenshots at desktop and 360px width.

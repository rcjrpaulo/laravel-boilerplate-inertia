# AGENTS.md

Guide for coding agents in this repository. `CLAUDE.md` is a symbolic link to this file.

## Context

Admin panel boilerplate: login, **users**, **roles** and **permissions**, plus an authentication API with Sanctum. Laravel
answers the screens with Inertia, and Vue 3 draws them. It is a starting point for other projects, so clarity is worth more
than the number of features.

The business rules are in `README.md` ("Business rules" section), each one with the file where it lives.

| File | When to read |
| --- | --- |
| `README.md` | Business rules and how to start the project |
| `docs/agents/architecture.md` | Before creating or moving code in `app/`, `routes/` or `resources/js` |
| `docs/agents/testing.md` | Before writing or changing a test |
| `docs/agents/database.md` | Before touching a migration, model, factory or seeder |
| `docs/agents/skills/*.md` | When planning, implementing, reviewing, testing or simplifying the documentation |

## Language

Code, database, comments, tests, documentation and commits are in English. Text that the user reads on the screens and in the
messages stays in Portuguese.

## Absolute constraints

1. **The server decides access.** Every action on users and roles calls `$this->authorize('<action>_<resource>')`. Hiding a
   button in Vue protects nothing.
2. **A permission is a row in the `permissions` table.** The Gate is born from it in
   `AppServiceProvider::registerPermissionGates`; do not write a Gate by hand or compare role names in the code.
3. **Whoever registers gets the `client` role** (`Role::defaultId()`), on the web and in the API.
4. **Writing and listing users and roles go through `app/Services`**, one class per action with `run()`. Do not call Eloquent
   to write inside the controller, and do not create a Repository.
5. **Validation lives in a Form Request** (`app/Http/Requests`), never in the controller.
6. **Every error goes through `app/Exceptions/Handler.php`.** On the web, it goes back to the previous screen with a notice; in
   the API, JSON `{"error": ...}`. Do not build an error response in a controller.
7. **The password never leaves in a response**: keep it in `User::$hidden`.
8. **No `v-html`.** Text goes in `{{ }}`.
9. **Texts, URLs and the JSON format do not change along with something else.** The tests check the exact value.

## Stack

PHP 8.4 or newer (coverage and CI use 8.5), Laravel 13, Sanctum 4, Inertia 3, Ziggy 2, PHPUnit 13, Pint 1, Larastan 3.
Front end: Vue 3.5 with the Options API, Vite 8, Tailwind CSS 4, Lucide, Vitest 5, ESLint 10, Prettier 3. Node 22 or newer.
SQLite by default, MariaDB with Sail.

## Structure

```
app/Http/Controllers/Web/    users and roles (Inertia)
app/Http/Controllers/Auth/   login, registration and password (Laravel Breeze)
app/Http/Controllers/API/    token authentication
app/Http/Requests/           validation, one folder per resource
app/Services/                one class per action: Users/, Roles/, Exceptions/
app/Exceptions/              Handler and the exceptions that become a notice to the person
app/Models/                  relations, scopes, accessors; Concerns/ has what is repeated
resources/js/Pages/          one screen per file, with the same path used in Inertia::render
resources/js/Layouts/        Authenticated (panel) and Guest (login and registration)
resources/js/Components/     reusable pieces; Shared/ has the pagination
routes/                      web.php, auth.php and api.php
tests/                       Feature and Unit in PHP; js/ with Vitest
```

## Commands

| Command | What it does |
| --- | --- |
| `composer lint` / `composer format` | Checks / fixes the PHP formatting |
| `composer analyse` | Larastan |
| `composer test` / `composer test:coverage` | PHP tests / with a minimum of 99% |
| `npm run lint` / `npm run lint:fix` | ESLint / with fixes |
| `npm run format:check` / `npm run format` | Checks / fixes the JavaScript formatting |
| `npm test` / `npm run coverage` | Vue tests / with a minimum of 99% |
| `npm run build` | Compiles into `public/build` |

Without PHP on the machine, put `.husky/with-php.sh` in front (`.husky/with-php.sh composer lint`): it uses the Docker image
`boilerplate-inertia-coverage`. How to build the image is in `README.md`.

## Lint, formatting and hooks

- `pint.json`: `laravel` preset, without `declare(strict_types=1)`. The list filters arrive from the URL as text and rely on
  the PHP conversion to `bool` and `int`.
- `phpstan.neon.dist`: level 8, no baseline. The reason for not being 9 is in the file.
- `eslint.config.js`: `eslint-plugin-vue` (`flat/recommended`) without warnings. A new component has a two-word name; the
  one-word ones that already existed are listed in the configuration.
- Husky in `.husky/`. `.npmrc` has `ignore-scripts=true`, so the hooks are only enabled with `npm run prepare`:
  - `commit-msg`: Conventional Commits;
  - `pre-commit`: ESLint, Prettier and Pint on the files of the commit;
  - `pre-push`: lint, analysis and coverage, in JavaScript and PHP.

## Git and publishing

- Main branch: `master`. Work on a branch with a PR; CI (`.github/workflows/ci.yml`) runs on the PR.
- Commits in English, in the format `type(scope): description`.
- There is no automatic publishing.
- A formatting-only commit goes into `.git-blame-ignore-revs`.

## Security

- A new panel route goes into the `auth` group of `routes/web.php`; an API one, into the `auth:sanctum` group of
  `routes/api.php`.
- What goes into `Inertia::render` is readable in the HTML of the page: send only what the screen uses.
- `.env` is not versioned. The `APP_KEY` in `phpunit.xml` is used by the tests only.
- The seed users have weak passwords on purpose. Do not run the seed on a public server.

## Definition of Done

- [ ] `composer lint`, `composer analyse` and `composer test:coverage` pass
- [ ] `npm run lint`, `npm run format:check`, `npm run coverage` and `npm run build` pass
- [ ] Changed screen opened in the browser, at computer and phone size
- [ ] New action tested with and without the permission
- [ ] New or changed rule described in `README.md`, with the file where it lives

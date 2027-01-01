# Tests

Two suites, both with a minimum coverage of 99%.

| Suite | Folder | What it covers |
| --- | --- | --- |
| PHPUnit | `tests/Feature` | The whole route: permission, validation, database, photo, notice and API JSON |
| PHPUnit | `tests/Unit` | Models, services, provider and seeders |
| Vitest | `tests/js` | Vue screens, layouts and components, without a server |

```bash
composer test                                # PHP
php artisan test --filter=UserControllerTest # one class or one test
npm test                                     # Vue
npx vitest run tests/js/user-pages.test.js   # one file
```

## PHP

- In-memory SQLite, `Storage::fake` for photos, `Http::fake` for Bootbox. No network and no `.env`.
- Names in English: `test_without_a_creation_date_the_label_is_empty`.
- Every panel action is tested with and without the permission. Without it, also check that the database did not change.
- The minimum is in `tests/coverage-check.php` and applies to the lines, methods and classes of `app/` and `routes/`.

## Vue

- Mount with `mountWith()` from `tests/js/helpers.js`: it replaces `$inertia`, `route()` and `<inertia-link>` with stand-ins.
- Test what the person sees and does: fill in, click and check the text or the call to `$inertia`. The text is checked in
  Portuguese, as the user reads it.
- The minimum is in `vitest.config.js`. Only `app.js`, which starts Inertia, is left out.

Do not use `@codeCoverageIgnore` or `v8 ignore`, and do not take a file out of the count, to pass.

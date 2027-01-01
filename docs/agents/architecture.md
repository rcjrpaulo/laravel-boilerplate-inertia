# Architecture

```
route
  -> auth middleware (web) or auth:sanctum (API)
    -> Form Request (validates)
      -> controller: authorize() with the permission name, calls the service, picks the response
        -> service (app/Services): performs one action
          -> Eloquent model
      -> Inertia::render('User/Index', props) -> resources/js/Pages/User/Index.vue
  error at any point -> app/Exceptions/Handler.php
```

## Services

Each user and role action is a class with a `run()` method: `ListUserService`, `StoreUserService`, `UpdateRolesService`. The
controller creates the instance and passes data that is already validated.

They exist because the action does more than store: it hashes the password, saves and deletes the photo, releases the
permissions of the role before deleting it. Each `run()` also keeps in `unexpected_error_message` the sentence the person sees
if something fails; the `Handler` reads that key.

The user ones read the photo straight from `request()`. It works in a controller, but not in a queue or command: if that is
needed, pass the file as a parameter.

The `Auth/` screens have no service. They came from Breeze and stay as the package delivers them, with the validation in a Form
Request.

## Where each thing goes

| I need | Goes in | Real example |
| --- | --- | --- |
| To validate | `app/Http/Requests/<Resource>/` | `User/StoreUserRequest`, `Auth/RegisterRequest` |
| A "who can" rule | Row in `permissions` + `authorize()` | `read_users` in `UserController::index` |
| An action that writes or lists | `app/Services/<Resource>/` | `UpdateUserService` |
| A filter | Model scope | `User::filterByName`, `Role::filterByLabel` |
| A derived value | Model accessor; when repeated, a trait in `Models/Concerns` | `HasCreatedAtLabel`, `photo_url` |
| To warn the person about a problem | `WebResponseNotifyClientException` or `ApiResponseNotifyClientException` | `ErrorHandlingTest` shows the usage |
| A success notice | `session()->flash('success', '...')` | Shown by `Layouts/Authenticated.vue` |
| Data for every screen | `HandleInertiaRequests::share` | `auth.user`, `flash` |

## Front end

- Options API on every screen. Order in the file: `template`, `script`, `style`.
- Tags in kebab-case: `<inertia-link>`, `<page-header>`.
- A prop always has a type. What the server always sends is `required`; what may be missing has a `default`.
- URLs come from `route('name')`, never written by hand.
- Style with Tailwind classes. What is repeated in buttons and fields is in `resources/css/app.css` (`btn`, `field`).

## Decisions worth knowing

- **Permissions in the table, no Policy.** The rule depends only on the role of who is asking, not on the record. There is a
  single exception: nobody deletes their own user, checked in `UserController::destroy`. If another per-record rule shows up
  ("only the owner edits"), then create a Policy.
- **Without permission, the web goes back with a notice instead of showing a 403.** The same goes for a page that does not
  exist. It is the behavior of the `Handler`, covered by `ErrorHandlingTest`.
- **`Model::preventLazyLoading`**: load relations with `with()` or `load()` before sending them to the screen.
- **`User` does not implement `MustVerifyEmail`.** The verification routes exist, but nothing makes verification mandatory.

## Creating a new resource

Migration, model and factory; the four permissions in `PermissionSeeder`; Form Requests; services; controller in `Web/`; route
in the `auth` group; screens in `Pages/<Resource>` following `Pages/Role`; item in `Layouts/Authenticated.vue`; tests in
`tests/Feature/Web` and `tests/js`; rules in `README.md`.

## References

Official documentation consulted for the decisions above:

- Laravel 13: [directory structure](https://laravel.com/docs/13.x/structure),
  [Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation),
  [authorization](https://laravel.com/docs/13.x/authorization),
  [current user through an attribute](https://laravel.com/docs/13.x/container),
  [loading relations](https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading)
- Inertia 3: [authorization](https://laravel.com/inertia/docs/v3/security/authorization)
- Vue: [style guide](https://vuejs.org/style-guide/), [testing](https://vuejs.org/guide/scaling-up/testing.html),
  [eslint-plugin-vue](https://eslint.vuejs.org/user-guide/)
- Tools: [Pint](https://laravel.com/docs/13.x/pint), [Larastan](https://github.com/larastan/larastan),
  [PHPUnit coverage](https://docs.phpunit.de/en/13.1/code-coverage.html),
  [Vitest coverage](https://vitest.dev/guide/coverage)

# Database

SQLite at `database/database.sqlite` by default; MariaDB with Sail. The code has to work on both.

```
users n--1 roles n--n permissions     (permission_role table)
users 1--n personal_access_tokens     (Sanctum)
```

- `roles` and `permissions` use `SoftDeletes`. A deleted role disappears from the relations: `$user->role` becomes null, so use
  `$user->role?->...`.
- `users` has the `deleted_at` column, but the model does not use `SoftDeletes`: deleting a user removes the row.
- `users.email` is unique in the database. Registration validates it beforehand; creating and editing in the panel do not.
- `permissions` feeds the Gates when the application starts. Without the table, no Gate is created and nothing breaks.

## Changes

- A published migration is not edited: create another one (example:
  `2026_12_24_000000_add_expires_at_to_personal_access_tokens_table.php`).
- When the table changes, change the factory, `$fillable` and the seeder with it.
- A new permission goes into `PermissionSeeder`; `PermissionRoleSeeder` gives all of them to the first role.
- `php artisan migrate:fresh --seed` erases the local database. Run it only when the person asks.

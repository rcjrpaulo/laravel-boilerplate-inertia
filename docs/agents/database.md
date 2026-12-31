# Banco de dados

SQLite em `database/database.sqlite` por padrão; MariaDB com o Sail. O código precisa funcionar nos dois.

```
users n--1 roles n--n permissions     (tabela permission_role)
users 1--n personal_access_tokens     (Sanctum)
```

- `roles` e `permissions` usam `SoftDeletes`. Papel apagado some dos relacionamentos: `$user->role` vira nulo, então use
  `$user->role?->...`.
- `users` tem a coluna `deleted_at`, mas o model não usa `SoftDeletes`: apagar usuário remove a linha.
- `users.email` é único no banco. O cadastro valida antes; a criação e a edição pelo painel, não.
- `permissions` alimenta os Gates na subida da aplicação. Sem a tabela, nenhum Gate é criado e nada quebra.

## Mudanças

- Migration já publicada não é editada: crie outra (exemplo:
  `2026_12_24_000000_add_expires_at_to_personal_access_tokens_table.php`).
- Mudou a tabela, mude junto a factory, `$fillable` e o seeder.
- Permissão nova entra em `PermissionSeeder`; `PermissionRoleSeeder` dá todas ao primeiro papel.
- `php artisan migrate:fresh --seed` apaga o banco local. Rode só quando a pessoa pedir.

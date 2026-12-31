# Testes

Duas suítes, as duas com mínimo de 99% de cobertura.

| Suíte | Pasta | O que cobre |
| --- | --- | --- |
| PHPUnit | `tests/Feature` | Rota inteira: permissão, validação, banco, foto, aviso e JSON da API |
| PHPUnit | `tests/Unit` | Models, serviços, provider e seeders |
| Vitest | `tests/js` | Telas, layouts e componentes Vue, sem servidor |

```bash
composer test                                # PHP
php artisan test --filter=UserControllerTest # uma classe ou um teste
npm test                                     # Vue
npx vitest run tests/js/user-pages.test.js   # um arquivo
```

## PHP

- SQLite em memória, `Storage::fake` para foto, `Http::fake` para o Bootbox. Nada de rede nem de `.env`.
- Nome em português: `test_sem_data_de_criacao_o_rotulo_fica_vazio`.
- Toda ação do painel é testada com e sem a permissão. Sem ela, confira também que o banco não mudou.
- O mínimo está em `tests/coverage-check.php` e vale para linhas, métodos e classes de `app/` e `routes/`.

## Vue

- Monte com `mountWith()` de `tests/js/helpers.js`: ele troca `$inertia`, `route()` e `<inertia-link>` por dublês.
- Teste o que a pessoa vê e faz: preencha, clique e confira o texto ou a chamada ao `$inertia`.
- O mínimo está em `vitest.config.js`. Só `app.js`, que inicia o Inertia, fica fora.

Não use `@codeCoverageIgnore`, `v8 ignore` nem tire arquivo da conta para passar.

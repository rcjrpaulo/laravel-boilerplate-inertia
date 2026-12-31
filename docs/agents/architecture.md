# Arquitetura

```
rota
  -> middleware auth (web) ou auth:sanctum (API)
    -> Form Request (valida)
      -> controller: authorize() com o nome da permissão, chama o serviço, escolhe a resposta
        -> serviço (app/Services): executa uma ação
          -> model Eloquent
      -> Inertia::render('User/Index', props) -> resources/js/Pages/User/Index.vue
  erro em qualquer ponto -> app/Exceptions/Handler.php
```

## Serviços

Cada ação de usuário e papel é uma classe com um método `run()`: `ListUserService`, `StoreUserService`,
`UpdateRolesService`. O controller cria a instância e passa dados já validados.

Eles existem porque a ação faz mais do que gravar: criptografa a senha, salva e apaga a foto, solta as permissões do papel
antes de deletar. Cada `run()` também guarda em `unexpected_error_message` a frase que a pessoa vê se algo falhar; o
`Handler` lê essa chave.

Os de usuário leem a foto direto de `request()`. Funciona em controller, mas não em fila ou comando: se precisar disso,
passe o arquivo como parâmetro.

As telas de `Auth/` não têm serviço. Vieram do Breeze e seguem como o pacote entrega, com a validação em Form Request.

## Onde colocar cada coisa

| Preciso de | Vai em | Exemplo real |
| --- | --- | --- |
| Validar | `app/Http/Requests/<Recurso>/` | `User/StoreUserRequest`, `Auth/RegisterRequest` |
| Regra "quem pode" | Linha em `permissions` + `authorize()` | `read_users` em `UserController::index` |
| Ação que grava ou lista | `app/Services/<Recurso>/` | `UpdateUserService` |
| Filtro | Scope no model | `User::filterByName`, `Role::filterByLabel` |
| Valor derivado | Accessor no model; repetido, trait em `Models/Concerns` | `HasCreatedAtLabel`, `photo_url` |
| Avisar a pessoa de um problema | `WebResponseNotifyClientException` ou `ApiResponseNotifyClientException` | `ErrorHandlingTest` mostra o uso |
| Aviso de sucesso | `session()->flash('success', '...')` | Mostrado por `Layouts/Authenticated.vue` |
| Dado de todas as telas | `HandleInertiaRequests::share` | `auth.user`, `flash` |

## Front-end

- Options API em todas as telas. Ordem no arquivo: `template`, `script`, `style`.
- Tags em kebab-case: `<inertia-link>`, `<page-header>`.
- Prop sempre com tipo. O que o servidor manda sempre é `required`; o que pode faltar tem `default`.
- URL vem de `route('nome')`, nunca escrita à mão.
- Estilo com classes do Tailwind. O que se repete em botões e campos está em `resources/css/app.css` (`btn`, `field`).

## Decisões que valem saber

- **Permissões na tabela, sem Policy.** A regra depende só do papel de quem pede, não do registro. A exceção é uma só:
  ninguém deleta o próprio usuário, conferido em `UserController::destroy`. Se surgir outra regra por registro ("só o
  dono edita"), aí sim crie uma Policy.
- **Sem permissão, a web volta com aviso em vez de mostrar 403.** O mesmo vale para página inexistente. É o comportamento do
  `Handler`, coberto por `ErrorHandlingTest`.
- **`Model::preventLazyLoading`**: carregue relacionamento com `with()` ou `load()` antes de mandar para a tela.
- **`User` não implementa `MustVerifyEmail`.** As rotas de verificação existem, mas nada obriga a verificar.

## Criar um recurso novo

Migration, model e factory; as quatro permissões em `PermissionSeeder`; Form Requests; serviços; controller em `Web/`; rota
no grupo `auth`; telas em `Pages/<Recurso>` seguindo `Pages/Role`; item em `Layouts/Authenticated.vue`; testes em
`tests/Feature/Web` e `tests/js`; regras no `README.md`.

## Referências

Documentação oficial consultada para as decisões acima:

- Laravel 13: [estrutura de pastas](https://laravel.com/docs/13.x/structure),
  [Form Requests](https://laravel.com/docs/13.x/validation#form-request-validation),
  [autorização](https://laravel.com/docs/13.x/authorization),
  [usuário atual por atributo](https://laravel.com/docs/13.x/container),
  [carregamento de relacionamentos](https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading)
- Inertia 3: [autorização](https://laravel.com/inertia/docs/v3/security/authorization)
- Vue: [guia de estilo](https://vuejs.org/style-guide/), [testes](https://vuejs.org/guide/scaling-up/testing.html),
  [eslint-plugin-vue](https://eslint.vuejs.org/user-guide/)
- Ferramentas: [Pint](https://laravel.com/docs/13.x/pint), [Larastan](https://github.com/larastan/larastan),
  [cobertura no PHPUnit](https://docs.phpunit.de/en/13.1/code-coverage.html),
  [cobertura no Vitest](https://vitest.dev/guide/coverage)

# AGENTS.md

Guia para agentes de código neste repositório. `CLAUDE.md` é um link simbólico para este arquivo.

## Contexto

Boilerplate de painel administrativo: login, **usuários**, **papéis** e **permissões**, mais uma API de autenticação com
Sanctum. O Laravel responde as telas com Inertia, e o Vue 3 desenha. Serve de ponto de partida para outros projetos, então
clareza vale mais que quantidade de recursos.

As regras de negócio estão no `README.md` (seção "Regras de negócio"), cada uma com o arquivo onde mora.

| Arquivo | Quando ler |
| --- | --- |
| `README.md` | Regras de negócio e como subir o projeto |
| `docs/agents/architecture.md` | Antes de criar ou mover código em `app/`, `routes/` ou `resources/js` |
| `docs/agents/testing.md` | Antes de escrever ou mudar teste |
| `docs/agents/database.md` | Antes de mexer em migration, model, factory ou seeder |
| `docs/agents/skills/*.md` | Ao planejar, implementar, revisar, testar ou simplificar a documentação |

## Restrições absolutas

1. **Quem decide acesso é o servidor.** Toda ação de usuários e papéis chama `$this->authorize('<ação>_<recurso>')`.
   Esconder botão no Vue não protege nada.
2. **Permissão é linha na tabela `permissions`.** O Gate nasce dela em `AppServiceProvider::registerPermissionGates`; não
   escreva Gate à mão nem compare nome de papel no código.
3. **Quem se cadastra recebe o papel `client`** (`Role::defaultId()`), na web e na API.
4. **Escrita e listagem de usuários e papéis passam por `app/Services`**, uma classe por ação com `run()`. Não chame o
   Eloquent para gravar dentro do controller, e não crie Repository.
5. **Validação fica em Form Request** (`app/Http/Requests`), nunca no controller.
6. **Todo erro passa por `app/Exceptions/Handler.php`.** Na web, volta para a tela anterior com aviso; na API, JSON
   `{"error": ...}`. Não monte resposta de erro em controller.
7. **Senha nunca sai na resposta**: continue com ela em `User::$hidden`.
8. **Nada de `v-html`.** Texto vai com `{{ }}`.
9. **Textos, URLs e formato do JSON não mudam de carona.** Os testes conferem o valor exato.

## Stack

PHP 8.4 ou mais novo (cobertura e CI usam 8.5), Laravel 13, Sanctum 4, Inertia 3, Ziggy 2, PHPUnit 13, Pint 1, Larastan 3.
Front-end: Vue 3.5 com Options API, Vite 8, Tailwind CSS 4, Lucide, Vitest 5, ESLint 10, Prettier 3. Node 22 ou mais novo.
SQLite por padrão, MariaDB com o Sail.

## Estrutura

```
app/Http/Controllers/Web/    usuários e papéis (Inertia)
app/Http/Controllers/Auth/   login, cadastro e senha (Laravel Breeze)
app/Http/Controllers/API/    autenticação por token
app/Http/Requests/           validação, uma pasta por recurso
app/Services/                uma classe por ação: Users/, Roles/, Exceptions/
app/Exceptions/              Handler e as exceções que viram aviso para a pessoa
app/Models/                  relacionamentos, scopes, accessors; Concerns/ tem o que se repete
resources/js/Pages/          uma tela por arquivo, com o mesmo caminho usado em Inertia::render
resources/js/Layouts/        Authenticated (painel) e Guest (login e cadastro)
resources/js/Components/     peças reutilizáveis; Shared/ tem a paginação
routes/                      web.php, auth.php e api.php
tests/                       Feature e Unit em PHP; js/ com o Vitest
```

## Comandos

| Comando | O que faz |
| --- | --- |
| `composer lint` / `composer format` | Confere / corrige a formatação do PHP |
| `composer analyse` | Larastan |
| `composer test` / `composer test:coverage` | Testes PHP / com mínimo de 99% |
| `npm run lint` / `npm run lint:fix` | ESLint / com correção |
| `npm run format:check` / `npm run format` | Confere / corrige a formatação do JavaScript |
| `npm test` / `npm run coverage` | Testes Vue / com mínimo de 99% |
| `npm run build` | Compila em `public/build` |

Sem PHP na máquina, ponha `.husky/com-php.sh` na frente (`.husky/com-php.sh composer lint`): ele usa a imagem Docker
`boilerplate-inertia-cobertura`. A criação da imagem está no `README.md`.

## Lint, formatação e hooks

- `pint.json`: preset `laravel`, sem `declare(strict_types=1)`. Os filtros das listas chegam da URL como texto e contam com
  a conversão do PHP para `bool` e `int`.
- `phpstan.neon.dist`: nível 8, sem baseline. O motivo de não ser o 9 está no arquivo.
- `eslint.config.js`: `eslint-plugin-vue` (`flat/recommended`) sem avisos. Componente novo tem nome com duas palavras; os
  de uma palavra que já existiam estão listados na configuração.
- Husky em `.husky/`. O `.npmrc` tem `ignore-scripts=true`, então os hooks só ligam com `npm run prepare`:
  - `commit-msg`: Conventional Commits;
  - `pre-commit`: ESLint, Prettier e Pint nos arquivos do commit;
  - `pre-push`: lint, análise e cobertura, em JavaScript e PHP.

## Git e publicação

- Branch principal: `master`. Trabalhe em branch com PR; a CI (`.github/workflows/ci.yml`) roda no PR.
- Commits em português, no formato `tipo(escopo): descrição`.
- Não há publicação automática.
- Commit só de formatação entra em `.git-blame-ignore-revs`.

## Segurança

- Rota nova do painel entra no grupo `auth` de `routes/web.php`; da API, no grupo `auth:sanctum` de `routes/api.php`.
- O que vai em `Inertia::render` fica legível no HTML da página: mande só o que a tela usa.
- `.env` não é versionado. A `APP_KEY` de `phpunit.xml` serve só para os testes.
- Os usuários do seed têm senha fraca de propósito. Não rode o seed em servidor público.

## Definition of Done

- [ ] `composer lint`, `composer analyse` e `composer test:coverage` passam
- [ ] `npm run lint`, `npm run format:check`, `npm run coverage` e `npm run build` passam
- [ ] Tela alterada aberta no navegador, no tamanho de computador e de celular
- [ ] Ação nova testada com e sem a permissão
- [ ] Regra nova ou alterada descrita no `README.md`, com o arquivo onde mora

# Laravel Boilerplate (Inertia + Vue 3)

[![CI](https://github.com/rcjrpaulo/laravel-boilerplate-inertia/actions/workflows/ci.yml/badge.svg)](https://github.com/rcjrpaulo/laravel-boilerplate-inertia/actions/workflows/ci.yml)

Boilerplate de painel administrativo com Laravel, Inertia e Vue 3, com o visual feito em Tailwind CSS 4.
Já vem com login, cadastro de usuários, papéis (roles) e permissões, e uma API de autenticação com Laravel Sanctum.

> Atualizado em dezembro de 2026 para as versões estáveis mais recentes de cada dependência.

## Telas

Prints do projeto rodando localmente, com dados fictícios.

<img src="docs/prints/usuarios.png" alt="Lista de usuários com filtro e ações" width="800">

| Login | Novo usuário | Papéis e permissões | No celular |
| --- | --- | --- | --- |
| <img src="docs/prints/login.png" alt="Tela de login" height="300"> | <img src="docs/prints/novo-usuario.png" alt="Formulário de criação de usuário" height="300"> | <img src="docs/prints/permissoes.png" alt="Edição de um papel e das permissões dele" height="300"> | <img src="docs/prints/celular.png" alt="Lista de usuários no celular" height="300"> |

## Destaques técnicos

- **Permissões que vêm do banco**: cada linha da tabela `permissions` vira um Gate, e toda ação do painel é conferida no
  servidor. Criar uma permissão não exige código novo no controle de acesso.
- **Uma classe por ação** em `app/Services`, com validação em Form Requests e controllers que só coordenam.
- **Erros em um lugar só**: o mesmo `Handler` devolve aviso na tela (web) ou JSON (API), sem mostrar detalhe técnico fora
  do ambiente local.
- **Duas suítes de teste**, PHPUnit e Vitest, cada uma com mínimo de 99% de cobertura.
- **Análise estática e lint**: Larastan no nível 8 sem baseline e ESLint com `eslint-plugin-vue` sem avisos.

As decisões de arquitetura, com o motivo de cada uma, estão em
[`docs/agents/architecture.md`](docs/agents/architecture.md).

## Stack e versões

| Camada | Tecnologia | Versão |
| --- | --- | --- |
| Linguagem | PHP | 8.6 (mínimo 8.4) |
| Backend | Laravel | 13 |
| API tokens | Laravel Sanctum | 4 |
| Ponte backend/frontend | Inertia (`inertia-laravel` + `@inertiajs/vue3`) | 3 |
| Rotas no JavaScript | Ziggy | 2 |
| Frontend | Vue | 3.5 |
| Build | Vite (`laravel-vite-plugin` 3) | 8 |
| CSS | Tailwind CSS (`@tailwindcss/vite`), sem Bootstrap nem jQuery | 4 |
| Ícones | Lucide (`@lucide/vue`) | 1 |
| Testes PHP | PHPUnit (cobertura com pcov) | 13 |
| Testes JavaScript | Vitest + Vue Test Utils | 5 / 2 |
| Qualidade | Pint, Larastan, ESLint, Prettier, Husky | 1 / 3 / 10 / 3 / 9 |
| JavaScript | Node.js | 22 ou mais novo |

As versões exatas estão em `composer.lock` e `package-lock.json`.

## Como rodar

Você precisa de PHP 8.4+ (com `pdo_sqlite` ou `pdo_mysql`, `mbstring`), Composer 2 e Node.js 22 ou mais novo.

```bash
# na raiz do projeto faça um arquivo .env com base no exemplo
$ cp .env.example .env

# o padrão é SQLite (arquivo database/database.sqlite). Crie o arquivo:
$ touch database/database.sqlite
# para usar MySQL/MariaDB, troque DB_CONNECTION no .env e configure as credenciais do seu banco

# instale as dependências PHP
$ composer install

# gere a chave para seu arquivo .env
$ php artisan key:generate

# configure o atalho do storage para a pasta public (fotos de perfil)
$ php artisan storage:link

# rode migrations e seeds
$ php artisan migrate:fresh --seed

# instale as dependências javascript e gere os assets
$ npm install
$ npm run build

# inicie seu projeto
$ php artisan serve

# acesse: http://127.0.0.1:8000
```

Atalho: `composer setup` faz os passos acima de uma vez (menos o `serve`).

Para desenvolver com recarregamento automático, rode `npm run dev` em outro terminal (ou `composer dev`, que sobe servidor, logs e Vite juntos).

Os arquivos gerados pelo Vite ficam em `public/build` e não vão para o git.

### Usuários criados pelo seed

| E-mail | Senha | Papel |
| --- | --- | --- |
| `admin@admin.com` | `admin` | Administrador (todas as permissões) |
| `client@client.com` | `client` | Cliente (nenhuma permissão) |

### Rodando com Docker (Laravel Sail)

O `docker-compose.yml` usa o Laravel Sail com PHP 8.6, MariaDB 11, Redis e Selenium.

```bash
$ cp .env.example .env
# no .env use: DB_CONNECTION=mariadb, DB_HOST=mariadb, DB_DATABASE=laravel, DB_USERNAME=sail, DB_PASSWORD=password, REDIS_HOST=redis

# instala a pasta vendor (o Sail vem pelo Composer) sem precisar de PHP na máquina
$ docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app composer:latest composer install --ignore-platform-reqs

$ ./vendor/bin/sail up -d
$ ./vendor/bin/sail artisan key:generate
$ ./vendor/bin/sail artisan storage:link
$ ./vendor/bin/sail artisan migrate:fresh --seed
$ ./vendor/bin/sail npm install
$ ./vendor/bin/sail npm run build

# acesse: http://localhost
```

## Como testar

Há duas suítes: PHP (PHPUnit) e JavaScript (Vitest + Vue Test Utils). As duas exigem **no mínimo 99% de cobertura** e falham abaixo disso.

```bash
# testes PHP (usam SQLite em memória, não precisam de .env nem de banco)
$ php artisan test

# testes PHP com cobertura (precisa da extensão pcov); falha se linhas, métodos ou classes ficarem abaixo de 99%
$ composer test:coverage

# testes JavaScript das páginas, layouts e componentes Vue
$ npm test

# testes JavaScript com cobertura; falha se statements, branches, functions ou lines ficarem abaixo de 99%
$ npm run test:coverage
```

O que entra na conta da cobertura:

| Suíte | Medido | Fora da conta (e por quê) |
| --- | --- | --- |
| PHP | tudo em `app/` e `routes/` (incluindo as closures das rotas) | nada dentro dessas pastas; `config/`, `bootstrap/`, `database/` e `public/` não são medidos por serem configuração, migrations/seeders e arquivos de terceiros |
| JavaScript | todos os `.vue` e `.js` de `resources/js` | só `resources/js/app.js`, que apenas inicializa o Inertia |

O mínimo do PHP fica em `tests/coverage-check.php` (chamado pelo script `test:coverage` do `composer.json`) e o do JavaScript em `vitest.config.js`.

Sem PHP na máquina, dá para rodar com Docker. Crie a imagem uma vez:

```bash
$ docker build -t boilerplate-inertia-cobertura -f Dockerfile.coverage .
$ docker run --rm -v "$PWD":/app boilerplate-inertia-cobertura composer install

# testes PHP com cobertura
$ docker run --rm -v "$PWD":/app boilerplate-inertia-cobertura
```

## Desenvolvimento

| Comando | O que faz |
| --- | --- |
| `composer lint` / `composer format` | Confere / corrige a formatação do PHP |
| `composer analyse` | Análise estática com Larastan |
| `composer test:coverage` | Testes PHP com cobertura mínima de 99% |
| `npm run lint` / `npm run lint:fix` | ESLint no JavaScript e no Vue / com correção |
| `npm run format:check` / `npm run format` | Confere / corrige a formatação do JavaScript |
| `npm run coverage` | Testes Vue com cobertura mínima de 99% |

Ligue os hooks do Git uma vez, depois de clonar (o `.npmrc` não deixa o npm fazer isso sozinho):

```bash
$ npm ci && npm run prepare
```

Eles conferem a mensagem do commit (Conventional Commits), os arquivos alterados e, no push, lint, análise e cobertura.
Sem PHP na máquina, os hooks usam a imagem Docker criada acima. O mesmo vale para os comandos do Composer:
`.husky/com-php.sh composer lint`.

Arquitetura, convenções de teste e regras para quem contribui (pessoas e agentes de IA): [`AGENTS.md`](AGENTS.md).

## Regras de negócio

Resumo do que o sistema faz hoje. Cada regra aponta para o código onde ela está.

### Entrar, sair e cadastro (web)

- Só quem está logado abre o dashboard e as telas de usuários e papéis. Visitante é mandado para `/login` (`routes/web.php`, grupo `auth`).
- Quem já está logado não abre login, cadastro nem recuperação de senha: vai para o dashboard (`routes/auth.php`, middleware `guest`).
- Login pede e-mail válido e senha. Depois de **5 tentativas erradas** com o mesmo e-mail e IP, o login fica bloqueado por um tempo, mesmo com a senha certa. Um login certo zera a contagem (`app/Http/Requests/Auth/LoginRequest.php`).
- Depois do login a pessoa volta para a tela que tentou abrir, ou vai para o dashboard (`AuthenticatedSessionController`).
- Cadastro pede nome (até 255 letras), e-mail válido e único, senha com no mínimo 8 caracteres e confirmação igual. Quem se cadastra recebe o papel **Cliente** e já entra logado (`RegisteredUserController`, `Role::defaultId()`).
- "Esqueci a senha" manda um link por e-mail só para e-mails cadastrados. A nova senha precisa do token do link, ter 8 caracteres e confirmação (`PasswordResetLinkController`, `NewPasswordController`).
- Verificação de e-mail: o link é assinado e só vale para o próprio usuário; o reenvio é limitado a 6 por minuto (`VerifyEmailController`, `routes/auth.php`).
- Confirmar senha: confere a senha do usuário logado e guarda o horário na sessão (`ConfirmablePasswordController`).

### Papéis e permissões

- Todo usuário tem um papel. Cada papel tem uma lista de permissões (`app/Models/User.php`, `Role.php`, `Permission.php`).
- As 8 permissões são: criar, ver, atualizar e deletar **usuários** (`create_users`, `read_users`, `update_users`, `delete_users`) e o mesmo para **papéis** (`create_roles`, `read_roles`, `update_roles`, `delete_roles`) (`database/seeders/PermissionSeeder.php`).
- O seed cria o papel **Administrador** com todas as permissões e o papel **Cliente** sem nenhuma (`PermissionRoleSeeder`).
- Cada permissão do banco vira um Gate automaticamente. O usuário passa se o papel dele tem aquela permissão. Usuário sem papel (papel deletado) não tem nenhuma permissão (`AppServiceProvider::registerPermissionGates`).
- Quem pode o quê (`UserController` e `RoleController`):

| Ação | Permissão exigida |
| --- | --- |
| Listar e ver usuários | `read_users` |
| Abrir a tela de criar e criar usuário | `create_users` |
| Abrir a tela de editar e atualizar usuário (inclusive trocar a foto pelo modal) | `update_users` |
| Deletar usuário | `delete_users` |
| Listar e ver papéis | `read_roles` |
| Abrir a tela de criar e criar papel | `create_roles` |
| Abrir a tela de editar e atualizar papel | `update_roles` |
| Deletar papel | `delete_roles` |
| Trocar as permissões de um papel | `update_roles` |

- O dashboard só exige estar logado.
- Quem não tem a permissão volta para a tela anterior com uma mensagem de erro e nada é alterado (`app/Exceptions/Handler.php`).

### Usuários

- Criar usuário exige nome, e-mail, papel e senha; a foto é opcional e precisa ser um arquivo (`StoreUserRequest`).
- Atualizar usuário aceita qualquer campo vazio (`UpdateUserRequest`). Senha vazia mantém a senha atual; sem foto nova a foto atual é mantida (`UpdateUserService`).
- A senha é sempre guardada criptografada e nunca é enviada para a tela nem para a API (`StoreUserService`, `User::$hidden`).
- A foto fica em `storage/app/public/files/user/{id}` e é mostrada por `/storage/...`. Ao trocar a foto, a antiga é apagada; ao deletar o usuário, a foto também é apagada (`UpdateUserService`, `DestroyUserService`, `User::getPhotoUrlAttribute`).
- A lista de usuários filtra por nome, mostra 20 por página e aceita `items_per_page` e `pagination=0` (sem paginar) (`ListUserService`).
- Na lista, o usuário logado não vê o botão de deletar a si mesmo (`resources/js/Pages/User/Index.vue`).
- E-mail repetido ao criar usuário pelo painel não é validado antes: o banco recusa e a tela mostra "Oops ! Houve um problema ao tentar criar usuário".

### Papéis

- Criar papel exige nome e label em texto; ao atualizar os dois são opcionais (`StoreRoleRequest`, `UpdateRoleRequest`).
- Deletar papel é "soft delete": ele some das telas, as permissões ligadas a ele são removidas e os usuários daquele papel ficam sem permissão nenhuma (`DestroyRolesService`).
- A tela de editar papel mostra as permissões agrupadas (Usuários, Grupos) e salva exatamente as que estiverem marcadas (`RoleController::edit` e `updatePermissions`).
- A lista de papéis filtra por label e pagina como a de usuários (`ListRolesService`).

### API (`/api/auth`)

- `POST /api/auth/register`: nome, e-mail válido e único e senha. Cria o usuário com o papel **Cliente** e devolve os dados dele (não devolve token).
- `POST /api/auth/login`: e-mail e senha. Devolve um token do Sanctum. Credenciais erradas devolvem 422.
- `GET /api/auth/user`, `POST /api/auth/logout` e `POST /api/auth/logout-all-devices` exigem o token (`Authorization: Bearer ...`). O logout apaga só o token usado; o "todos os dispositivos" apaga todos os tokens do usuário.
- Limite de 600 requisições por minuto (`bootstrap/app.php`).
- Erros da API sempre vêm em JSON no formato `{"error": ...}`: 401 sem token, 422 com os erros de validação, 404 para rota que não existe, 405 para método errado, 429 acima do limite de requisições e 500 com "Houve um erro inesperado" para o resto (`Handler::renderForApi`).

### Erros e mensagens

- Na web, qualquer erro (inclusive falta de permissão e página que não existe) volta para a tela anterior com uma mensagem vermelha. Fora do ambiente local o detalhe técnico não aparece: vale a mensagem amigável do serviço ("Oops ! Houve um problema ao tentar ...") ou "Houve um erro inesperado" (`Handler::renderForWeb`).
- Para avisar o usuário de propósito, o código lança `WebResponseNotifyClientException` (web) ou `ApiResponseNotifyClientException` (API, com o status HTTP no código da exceção).
- Mensagens de sucesso, aviso e erro são mostradas pelo layout a partir de `session()->flash('success' | 'warning' | 'error')` (`HandleInertiaRequests`, `resources/js/Layouts/Authenticated.vue`).
- Se `BOOTBOX_URL_API` e `BOOTBOX_TOKEN_API` estiverem preenchidos, os erros inesperados são enviados para esse serviço de monitoramento, com usuário, URL e dados da requisição. Se o serviço estiver fora do ar, o sistema segue normalmente (`StoreExceptionsService`).

## Coleção do Insomnia

Em `docs/Insomnia_2021-06-23.json` há uma coleção com as chamadas da API de autenticação (`/api/auth/...`) para importar no Insomnia.

## Features do Boilerplate
<ul>
    <li>Backend com Services, Form Requests com padrão de projeto já feito</li>
    <li>
        Pacotes para gerar migrations, models e factories a partir de banco existente
        <ul>
            <li><a href="https://github.com/kitloong/laravel-migrations-generator">laravel-migrations-generator</a> (<b>php artisan migrate:generate</b>)</li>
            <li><a href="https://github.com/reliese/laravel">Reliese Laravel Model Generator</a> (<b>php artisan code:models</b>)</li>
            <li><a href="https://github.com/TheDoctor0/laravel-factory-generator">laravel-factory-generator</a> (<b>php artisan generate:factory</b>)</li>
        </ul>
    </li>
    <li>
        Laravel Sail <a href="https://laravel.com/docs/13.x/sail">Link</a>
    </li>
    <li>
        Laravel Sanctum pronto para uso (rotas feitas no api.php). Feito os métodos de cadastrar, logar, deslogar, deslogar de todos os dispositivos e retornar usuário logado <a href="https://laravel.com/docs/13.x/sanctum">Link</a>
    </li>
    <li>
        Autenticação com Laravel Breeze (telas de login, cadastro, recuperação de senha e verificação de e-mail já instaladas com Inertia/Vue) <a href="https://laravel.com/docs/13.x/starter-kits">Link</a>
    </li>
    <li>
        Debug Bar <a href="https://github.com/fruitcake/laravel-debugbar">Link</a>
    </li>
    <li>
        Gerando erro ao acessar relacionamento sem eager loading <a href="https://laravel.com/docs/13.x/eloquent-relationships#preventing-lazy-loading">Link</a>
    </li>
    <li>
        Painel próprio em Tailwind CSS 4, com menu que recolhe no computador e abre por cima no celular (resources/js/Layouts/Authenticated.vue) <a href="https://tailwindcss.com/docs">Link</a>
    </li>
    <li>
        Instalado o pacote predis e configurado database.php para rodar com redis facilmente
    </li>
    <li>
        Resources traduzidos para pt_BR (Form Requests e outras mensagens), na pasta <b>lang/</b>
    </li>
    <li>
        Tratando todos os erros por meio do Handler.php (app/Exceptions/Handler.php, registrado em bootstrap/app.php)
    </li>
    <li>
        Componente vue (resources/js/Components/Alert.vue) já integrado ao layout para mostrar as mensagens do tipo success, error e warning (session()->flash('error', 'mensagem de erro'))
    </li>
    <li>
        Fazendo os Gates de permissões automático no AppServiceProvider.php por meio da tabela permissions (@can e $this->authorize)
    </li>
    <li>
        Factories e Seeders de Users, Roles e Permissions feitas
    </li>
    <li>
        Testes de Features feitos de autenticação, Users, Roles e API
    </li>
    <li>
        Exemplo de Storage (salvando e apagando) feito na atualização e criação de usuário (salvando ou trocando foto de perfil do usuário)
    </li>
    <li>
        Exemplo de relacionamento many-to-many feito no RoleController (na tela de atualizar Papel) para associar permissões a um papel ($role->permissions()->sync($arrayDePermissions))
    </li>
    <li>
        Exemplo de paginação feita com Tailwind CSS (resources/js/Shared/Pagination.vue), podendo alterar número de itens por página e filtro por nome ou label
    </li>
</ul>

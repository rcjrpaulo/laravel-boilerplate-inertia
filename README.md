# Laravel Boilerplate (Inertia + Vue 3)

Boilerplate de painel administrativo com Laravel, Inertia e Vue 3, usando o tema AdminLTE 3.
Já vem com login, cadastro de usuários, papéis (roles) e permissões, e uma API de autenticação com Laravel Sanctum.

> Atualizado em dezembro de 2026 para as versões estáveis mais recentes de cada dependência.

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
| CSS utilitário | Tailwind CSS (`@tailwindcss/vite`) | 4 |
| Tema do painel | AdminLTE 3 (Bootstrap 4), em `public/adminlte`, `public/plugins` e `public/dist` | 3 |
| Testes PHP | PHPUnit | 13 |
| JavaScript | Node.js | 24 |

As versões exatas estão em `composer.lock` e `package-lock.json`.

## Como rodar

Você precisa de PHP 8.4+ (com `pdo_sqlite` ou `pdo_mysql`, `mbstring`), Composer 2 e Node.js 24.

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

```bash
# testes PHP (usam SQLite em memória, não precisam de .env nem de banco)
$ php artisan test
```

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
        Admin LTE 3 <a href="https://adminlte.io/themes/v3/">Link</a>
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
        Componente vue já integrado ao adminLTE para mostrar as mensagens do tipo success, error e warning (session()->flash('error', 'mensagem de erro'))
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
        Exemplo de paginação feita usando o bootstrap 4 (usado no Admin LTE 3), podendo alterar número de itens por página e filtro por nome ou label
    </li>
</ul>

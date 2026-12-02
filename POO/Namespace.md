# Namespaces no Laravel

No PHP puro, você decide do zero como organizar pastas e namespaces. No Laravel, o framework já traz essas convenções prontas, e comandos como o Artisan dependem delas.

<img src="imagens/logo-laravel.png" alt="Logo do Laravel: um ícone de cubos em contorno vermelho ao lado da palavra Laravel em vermelho" width="300">

*Figura 1: Logo do Laravel.*

## Sumário

1. [A raiz App aponta para app/](#1-a-raiz-app-aponta-para-app)
2. [Você raramente escreve require](#2-você-raramente-escreve-require)
3. [Rotas e Service Container](#3-rotas-e-service-container)
4. [Comandos Artisan seguem a convenção](#4-comandos-artisan-seguem-a-convenção)
5. [Outros namespaces importantes](#5-outros-namespaces-importantes)

## 1. A raiz App aponta para app/

No `composer.json` de um projeto Laravel, o mapeamento PSR-4 padrão define que o namespace `App\` corresponde à pasta `app/`. Tudo o que fica dentro de `app/` segue essa árvore:

| Arquivo | Declaração no topo |
|---|---|
| `app/Http/Controllers/AuthController.php` | `namespace App\Http\Controllers;` |
| `app/Models/User.php` | `namespace App\Models;` |
| `app/Services/AuthService.php` | `namespace App\Services;` |

A pasta `Services` não vem criada por padrão. Você a cria quando precisar organizar as regras de negócio dessa forma.

## 2. Você raramente escreve require

No guia sobre namespaces em PHP puro, foi preciso usar `require_once`. No Laravel, o Composer já cuida do autoload PSR-4, e o arquivo `public/index.php` inicia o ciclo da aplicação. Ao escrever `use App\Services\AuthService;` dentro de `App\Http\Controllers\AuthController`, o autoloader encontra o arquivo automaticamente.

## 3. Rotas e Service Container

As rotas e a injeção de dependência também usam o namespace, cada uma de um jeito.

Nas rotas (`routes/web.php` ou `routes/api.php`), você referencia a classe do controller com `::class`. Para isso, o arquivo de rotas precisa do `use` correspondente:

```php
<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
```

Na injeção de dependência, o Service Container lê o tipo declarado no construtor. No exemplo abaixo, `AuthService $authService` é resolvido como `App\Services\AuthService`. O Laravel instancia a classe e a injeta sem que você precise escrever `new AuthService()`:

```php
<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {}

    public function login(Request $request)
    {
        // ...
    }
}
```

## 4. Comandos Artisan seguem a convenção

Quando você roda comandos como `php artisan make:controller` ou `php artisan make:model`, o Laravel gera o arquivo no diretório esperado e já insere o `namespace` correspondente, como `App\Http\Controllers` ou `App\Models`.

Se você mudar o namespace raiz no `composer.json`, precisa manter essa mudança consistente. Caso contrário, os comandos geradores, os providers e as referências fixas podem deixar de funcionar.

## 5. Outros namespaces importantes

Além de `App\`, um projeto Laravel usa outros namespaces no dia a dia:

| Namespace | Onde fica | Exemplo |
|---|---|---|
| `App\` | `app/` | Controllers, Models e Services do seu projeto |
| `Database\Factories\` | `database/factories/` | Factories usadas em testes e seeds |
| `Database\Seeders\` | `database/seeders/` | Seeders que populam o banco |
| `Illuminate\` | `vendor/laravel/framework/src/Illuminate/` | Classes internas do framework, como Eloquent, HTTP e roteamento |
| Pacotes de terceiros | `vendor/` | Cada biblioteca traz seu próprio namespace raiz |
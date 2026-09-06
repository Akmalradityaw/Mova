# MOVA Framework

**Clean architecture for enterprise**

MOVA is an enterprise PHP framework (PHP 8.2+) built on **Clean Architecture**
with native support for **CQRS**, event-driven design, and **multi-tenancy**.
It targets engineering teams building large-scale, long-lived systems that need a
firm, tested, and maintainable structure — providing Clean Architecture, DDD, and
multi-tenancy as **built-in** features rather than manual conventions.

> **Name philosophy:** MOVA = *Momentum* + *Vast* — a vast momentum, symbolizing
> stability and large scalability for enterprise companies.

> **Status:** `v1.0.0` Stable — zero production dependencies, 315 tests green
> across 28 suites in the zero-dependency runner.
> See [CHANGELOG.md](CHANGELOG.md).

---

## 🆕 v1.0.0 Highlights

```php
// RBAC (config/auth.php defines roles) — middleware, code & views
Route::group(['middleware' => ['auth', 'role:admin,editor']], function () {
    Route::get('/panel', [PanelController::class, 'index']);
});
auth()->can('posts.edit');           // Gate check
// @role('admin') … @endrole  ·  @can('posts.edit') … @endcan

// Multi-tenancy — resolve per request, isolate per database
Route::group(['middleware' => ['tenant']], function () {
    Route::get('/home', [HomeController::class, 'index']); // tenant DB active
});
tenant()->switchTo('acme');
php verse migrate --tenant=acme       // migrate one tenant

// Relations with eager loading (no N+1)
$books = Book::with('author')->get(); // 2 queries total
$book->author->name;                  // lazy-load on demand
```

---

## ✨ Key Features

| Pillar | Focus | Implementation |
|--------|-------|----------------|
| **Stability** | Enterprise-grade reliability | Clean Architecture, SOLID principles |
| **Scalability** | System growth | Multi-tenant ready, queue system, horizontal scaling |
| **Security** | Built-in security | RBAC, SQL injection prevention, XSS protection (`.glass`), CSRF protection |

- **Architecture**: Clean Architecture (Entities, UseCases, Repositories, Presenters), CQRS, Dependency Injection with auto-wiring, event-driven.
- **View Engine `.glass`**: proprietary templating with `{{ }}` (escaped), `@if/@foreach/@for/@while`, `@include`, `@auth`, `@role/@can`, `@csrf`, `@method`, and more.
- **Routing**: HTTP verbs, dynamic parameters, resource controllers, named routes, middleware groups, parameterized middleware (`role:admin`, `can:posts.edit`).
- **Database**: MySQL / PostgreSQL / MariaDB (production), SQLite (dev/test); Query Builder (`whereIn`, pagination), Model relations (`belongsTo`/`hasMany`) with eager loading, transactions, Migration & Seeder, multi-tenant.
- **Validation**: built-in rules (`required`, `email`, `min`, `unique`, `exists`, `sometimes`, `file`/`mimes`, ...) plus custom rules via `Validator::extend()`.
- **Cache**: file/array drivers with TTL, `remember`/`forever`, `cache()` helper.
- **Uploads**: `UploadedFile` (`isValid/store/extension/size`), `Request::file()`, `db()`/`tenant()`/`auth()` helpers.
- **CLI `verse`**: scaffolding (`make:model`, `make:action`, `make:event`, ...), `migrate --tenant=ID`, `serve`, `tinker --exec="...;"`, `test`, and more.
- **Security**: config-driven RBAC (roles, wildcard permissions), XSS-safe views, CSRF middleware.

---

## 📋 Requirements

- PHP >= 8.2
- Composer
- PDO extension for the target database

---

## 🚀 Installation

```bash
composer create-project hexatech/mova my-app
cd my-app
cp .env.example .env
php verse key:generate
php verse start
```

The development server runs by default on `http://localhost:8000`.

---

## 🧭 Quick Usage

```php
// routes/web.php
Route::get('/', function () {
    return view('welcome');
});

Route::resource('products', ProductController::class);
```

```bash
# Scaffolding a Clean Architecture unit
php verse make:action CreateOrderAction
php verse make:event OrderCreated

# Database
php verse migrate
php verse db:seed

# REPL (interactive, piped, or one-shot)
php verse tinker
php verse tinker --exec="cache('k');"

# Run the test suite (315 tests, zero dependencies)
php verse test
```

---

## 📁 Project Structure

```
mova-core/
├── src/            # Framework core (Container, Routing, View, Database, Auth, ...)
├── app/            # Example application (Entities, Controllers, UseCases, Middleware)
├── config/         # App configuration
├── database/       # Migrations & seeders
├── routes/         # Route definitions
├── resources/      # .glass views
├── bootstrap/      # App bootstrap
├── public/         # Web entry point (index.php)
├── storage/        # Logs, cache, sessions, compiled views
├── tests/          # Test suites
├── verse           # CLI entry point
└── docs/           # Documentation (PRD, etc.)
```

Sandbox & release archives live outside this repository in sibling folders.

---

## 🪛 CLI (`verse`)

| Group | Commands |
|-------|----------|
| Basics | `version`, `list`, `welcome`, `help <cmd>` |
| Dev server | `start` (alias `serve`, custom `--port=8080`) |
| Scaffold | `make:model`, `make:controller`, `make:migration`, `make:middleware`, `make:view`, `make:command`, `make:action`, `make:event`, `make:dto`, `make:enum`, `make:resource` |
| Database | `migrate`, `migrate:fresh --seed`, `migrate:rollback --step`, `migrate:status`, `db:seed` (all with `--tenant=ID`) |
| Utility | `route:list`, `cache:clear`, `config:cache`, `optimize`, `tinker` (piped stdin or `--exec="...;"`), `test`, `key:generate` |

---

## 📜 License

MOVA uses a **dual licensing model**. See [`LICENSE`](LICENSE) for details.

- **MOVA Core** — Proprietary. Free for non-commercial use; commercial use requires
  a paid license (USD 999/year per organization).
- **MOVA Modules** — MIT. Free and open for redistribution.

---

## 🔗 Resources

- Website: https://hexatech.tech
- Docs: https://docs.hexatech.tech/mova
- GitHub: https://github.com/hexatech/mova
- Discord: https://discord.gg/hexatech

---

© 2026 Hexaverse Technology (Hexatech) — Akmal Raditya Wijaya.

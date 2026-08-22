# MOVA Framework

**Clean architecture for enterprise**

MOVA is an enterprise PHP framework (PHP 8.2+) built on **Clean Architecture**
with native support for **CQRS**, event-driven design, and **multi-tenancy**.
It targets engineering teams building large-scale, long-lived systems that need a
firm, tested, and maintainable structure — providing Clean Architecture, DDD, and
multi-tenancy as **built-in** features rather than manual conventions.

> **Name philosophy:** MOVA = *Momentum* + *Vast* — a vast momentum, symbolizing
> stability and large scalability for enterprise companies.

---

## ✨ Key Features

| Pillar | Focus | Implementation |
|--------|-------|----------------|
| **Stability** | Enterprise-grade reliability | Clean Architecture, SOLID principles |
| **Scalability** | System growth | Multi-tenant ready, queue system, horizontal scaling |
| **Security** | Built-in security | RBAC, SQL injection prevention, XSS protection (`.glass`), CSRF protection |

- **Architecture**: Clean Architecture (Entities, UseCases, Repositories, Presenters), CQRS, Dependency Injection with auto-wiring, event-driven.
- **View Engine `.glass`**: proprietary templating with `{{ }}` (escaped), `@if/@foreach/@include`, `@auth`, `@csrf`, and more.
- **Routing**: HTTP verbs, dynamic parameters, resource controllers, named routes, middleware groups.
- **Database**: MySQL / PostgreSQL / MariaDB (production), SQLite (dev/test); Query Builder, Migration & Seeder, multi-tenant.
- **Validation**: built-in rules (`required`, `email`, `min`, `unique`, `exists`, ...).
- **CLI `verse`**: scaffolding (`make:model`, `make:action`, `make:event`, ...), `migrate`, `serve`, `tinker`, and more.
- **Security**: RBAC, XSS-safe views, CSRF middleware.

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

# REPL
php verse tinker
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
| Basics | `version`, `list`, `--help` |
| Dev | `start` (alias `serve`) |
| Scaffold | `make:model`, `make:controller`, `make:migration`, `make:middleware`, `make:view`, `make:command`, `make:action`, `make:event`, `make:dto`, `make:enum`, `make:resource` |
| Database | `migrate`, `migrate:fresh --seed`, `migrate:rollback --step`, `migrate:status`, `db:seed` |
| Utility | `route:list`, `cache:clear`, `config:cache`, `optimize`, `tinker` |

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

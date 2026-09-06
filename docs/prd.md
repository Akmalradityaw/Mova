# Product Requirements Document (PRD)
# MOVA Framework — Hexatech Ecosystem

**Document Version**: 1.0
**Date**: Q3 2026
**Product**: MOVA v1.0.0 (Stable)
**Product Owner**: Hexaverse Technology (Hexatech)
**Author**: Akmal Raditya Wijaya

---

## 1. Executive Summary

MOVA is an enterprise PHP framework (PHP 8.2+) built on Clean
Architecture with native support for CQRS, event-driven design, and
multi-tenancy. MOVA targets engineering teams building enterprise-scale
applications that need a firm, tested, and maintainable code structure over
the long term — as an alternative to popular PHP frameworks that are more
flexible but less prescriptive in architecture (Laravel, Symfony,
CodeIgniter).

**Tagline**: "Clean architecture for enterprise"

**Name Philosophy**: MOVA comes from "Momentum" + "Vast" — a vast momentum,
symbolizing stability and large scalability for enterprise companies.

---

## 2. Background & Problems Solved

Enterprise teams building long-term PHP systems often face:

- Lack of a standard architecture structure, so large codebases and
  long-lived teams tend to become inconsistent and hard to maintain.
- Popular frameworks are un-opinionated about Clean Architecture, CQRS,
  and DDD, so teams must build their own conventions from scratch.
- Multi-tenant, RBAC, and queue system needs are often re-implemented
  manually in each project.

MOVA answers this by providing architecture patterns, CLI scaffolding, and
enterprise components as built-in framework parts, not third-party add-ons.

---

## 3. Product Goals

1. Provide a Clean Architecture structure (Entities, UseCases, Repositories,
   Presenters) as a built-in convention, not optional.
2. Accelerate enterprise code scaffolding (CQRS command/handler, DTO, domain
   event, enum, resource) through a single CLI (`verse`).
3. Provide built-in security and scalability components: RBAC, SQL
   injection/XSS/CSRF protection, multi-tenant database, and queue system.
4. Maintain high performance via support for both PHP-FPM and Swoole runtimes.

---

## 4. Target Users

- Enterprise engineering teams building large-scale internal systems that
  require strict architecture governance.
- Companies that need multi-tenancy as a core requirement (B2B SaaS,
  multi-branch/multi-client systems).
- Intermediate-to-advanced PHP developers familiar with Clean Architecture,
  DDD, and CQRS patterns.

---

## 5. Three Product Pillars

| Pillar | Focus | Key Implementation |
|---|---|---|
| **Stability** | Enterprise-grade reliability | Clean Architecture, SOLID principles |
| **Scalability** | System growth | Multi-tenant ready, queue system, horizontal scaling |
| **Security** | Built-in security | RBAC, SQL injection prevention, XSS protection (.glass), CSRF protection |

---

## 6. Technical Specifications

| Aspect | Detail |
|---|---|
| Language | PHP 8.2 minimum |
| Runtime | PHP-FPM or Swoole |
| License | Proprietary (Core) + MIT (Modules) |
| Package Manager | Composer |
| Repository | github.com/hexatech/mova |
| CLI Tool | `verse` |
| View Engine | `.glass` (proprietary, file extension `.glass.php`) |

---

## 7. Key Features (Functional Requirements)

### 7.1 Architecture
- Clean Architecture: Entities, UseCases, Repositories, Presenters.
- CQRS pattern with Command Bus.
- Dependency Injection Container with auto-wiring.
- Event-driven architecture (Event + Listener).
- Built-in Repository & Service Layer pattern.

### 7.2 View Engine `.glass`
Directives that must be supported:
- Echo: `{{ $var }}` (escaped), `{!! $var !!}` (raw).
- Condition: `@if/@elseif/@else/@endif`.
- Loops: `@foreach`, `@for`, `@while`.
- Auth: `@auth/@endauth`, `@guest/@endguest`.
- RBAC: `@role('admin')/@endrole`, `@can('posts.edit')/@endcan`.
- Others: `@csrf`, `@method('PUT')`, `@include`, `@error/@enderror`,
  `@dump`, `@dd`, `@env/@endenv`, `@old('field')`.

### 7.3 Routing
- Basic HTTP verbs: `get`, `post`, `put`, `delete`.
- Dynamic route parameters (`{id}`, `{slug}`).
- Automatic resource controller (7 CRUD routes via `Route::resource`).
- Named routes with the `route()` helper.
- Route groups with middleware.
- Parameterized route middleware (`role:admin,editor`, `can:posts.edit`).
- Route middleware aliases: `web`, `auth`, `guest`, `role`, `can`, `tenant`.

### 7.4 Database
- Native support: MySQL, PostgreSQL, MariaDB (production), SQLite
  (development/testing).
- Query builder with method chaining (`where`, `whereIn`, `orderBy`,
  `limit`, `get`, `paginate`).
- Basic operations: `all()`, `find()`, `findOrFail()`, `create()`,
  `update()`, `delete()`.
- Model relations (`belongsTo`/`hasMany`) with `with()` eager loading
  (constant queries, N+1-proof) and lazy loading via dynamic properties.
- Atomic `Connection::transaction()` (map and list formats).
- Migration system with rollback and seeding; driver-aware schema
  (`id()`/`unique()` compile per MySQL/SQLite/PostgreSQL).
- Active multi-tenancy: subdomain/header/fixed resolvers, per-tenant
  databases, `migrate*`/`db:seed --tenant=ID`.

### 7.5 Validation
Built-in rules: `required`, `email`, `min:N`, `max:N`, `numeric`, `alpha`,
`alpha_num`, `confirmed`, `unique:table`, `exists:table`, `sometimes`,
`nullable`, `file`, `mimes:...`. Custom rules via `Validator::extend()`.
File uploads validate through `UploadedFile` (`isValid/store/extension`).

### 7.6 CLI (`verse`)
- **Basic**: `version`, `list`, `welcome`, `help <cmd>`.
- **Dev server**: `start` (default port 8000, custom `--port`), alias `serve`.
- **Scaffolding**: `make:model` (with `-mcsr` flag), `make:controller`
  (with `--resource`), `make:migration`, `make:middleware`, `make:view`.
- **Clean Architecture generators**: `make:command`, `make:action`,
  `make:event`, `make:dto`, `make:enum`, `make:resource`.
- **Database**: `migrate`, `migrate:fresh` (with `--seed`),
  `migrate:rollback` (with `--step`), `migrate:status`, `db:seed`
  (with `--class`) — all with `--tenant=ID` for tenant databases.
- **Tinker (REPL)**: `tinker` (with `--no-format` and `--exec="...;"`
  one-shot mode; piped stdin supported); helpers `$app`, `db()`,
  `session()`, `cache()`, `tenant()`, `auth()`.
- **Utility**: `route:list`, `cache:clear`, `config:cache`, `optimize`,
  `test`, `key:generate`.

### 7.7 Security
- Built-in RBAC (Role-Based Access Control): config-driven roles with
  `*` wildcard, `Gate`, `HasRoles` trait, `role:`/`can:` middleware,
  `@role`/`@can` directives.
- SQL injection protection in the query builder.
- Automatic XSS protection in `.glass` (escaped echo by default).
- CSRF protection (the `@csrf` directive).

### 7.8 Project Structure
Standard directory structure (`app/Entities`, `app/UseCases`,
`app/Repositories`, `app/Presenters`, `app/Http/{Controllers,Middleware}`,
`app/Domain/{Events,Listeners}`, `app/DTOs`, `app/Enums`,
`app/ValueObjects`, `resources/views`, `config`,
`database/{migrations,seeders}`, `routes`, `bootstrap`, `storage`, `tests`,
`public`, `docs/`, `CHANGELOG.md`, `.env`).

---

## 8. Installation & Onboarding (User Flow)

```
composer create-project hexatech/mova my-app
cd my-app
cp .env.example .env
php verse key:generate
php verse start
```

Target: a new developer can run the development server in 5 steps from
installation.

---

## 9. Competitive Position

| Feature | MOVA | Laravel | Symfony | CodeIgniter |
|---|---|---|---|---|
| Clean Architecture | ✅ Built-in | ❌ | ⚠️ | ❌ |
| CQRS Pattern | ✅ Built-in | ❌ | ⚠️ | ❌ |
| DDD Support | ✅ Built-in | ❌ | ⚠️ | ❌ |
| Custom View Engine | ✅ .glass | Blade | Twig | ❌ |
| Dependency Injection | ✅ Auto-wiring | ✅ | ✅ | ❌ |
| Event-Driven | ✅ | ✅ | ✅ | ❌ |
| Multi-tenant | ✅ Built-in | ❌ | ❌ | ❌ |
| Learning Curve | Medium | Low | High | Low |
| Performance | High | Medium | High | Medium |

**Key Differentiation**: MOVA is the only one in this comparison that
provides Clean Architecture, CQRS, DDD, and multi-tenancy as built-in
features, not the result of manual configuration or extra packages.

**Trade-offs to watch out for**: the "Medium" learning curve and "High"
performance are claims from the source document — they need to be validated
with independent benchmarks before being used as marketing material.

---

## 10. Licensing & Monetization Model

| Component | License | Cost |
|---|---|---|
| MOVA Core (non-commercial) | Proprietary | Free |
| MOVA Core (commercial) | Proprietary | $999/year per organization |
| MOVA Modules | MIT | Free (open source), free redistribution |

Product implications: a licensing/activation mechanism is needed to
distinguish commercial vs non-commercial use of MOVA Core.

---

## 11. Roadmap

| Version | Timeline | Feature |
|---|---|---|
| v1.0.0  | Now           | Stable — RBAC, active multi-tenant, model relations + |
|         |               | eager loading, cache layer, DB transactions, file |
|         |               | uploads, custom validation rules, full .glass directives |
| v1.1.0  | Q4 2026       | Async queue drivers, PHPUnit/Pest integration, API |
|         |               | resources, belongsToMany, hidden model attributes, |
|         |               | rate limiting, down/up mode |
| v1.2.0  | Q2 2027       | Auth scaffold generator, conditional validation rules |
| v1.3.0  | Q3 2027       | Native WebSocket support |
| v1.4.0  | Q1 2028       | GraphQL native integration |
| v2.0.0  | Q3 2028       | Full async support (Swoole/RoadRunner) |

---

## 12. Success Metrics (Suggested)

The source document does not explicitly mention success metrics. The
following metrics are suggested for tracking after the v1.0.0 release:

- Number of new installs via Composer/Packagist per month (after v1.0.0
  release).
- Number of organizations with active commercial licenses.
- Average onboarding time for new developers (from install to running
  server).
- Community adoption of MIT modules (number of contributions/forks).
- Retention rate of projects still using MOVA after 6–12 months.

---

## 13. Risks & Open Questions

- **CQRS/Clean Architecture learning curve**: lower-to-mid tier developers
  may need additional onboarding material (tutorials, sample projects) not
  yet covered in this spec.
- **Dependency on the proprietary view engine (.glass)**: migration to/from
  other frameworks is harder than using the more widely known Blade/Twig.
- **Dual licensing model (Proprietary + MIT)**: legal clarity is needed on
  the boundaries of "non-commercial" use so it is not ambiguous for users.
- **No independent performance data yet**: the "Performance: High" claim
  needs public benchmark support.
- **WebSocket & GraphQL** are planned for v1.3.0 & v1.4.0 — not part of
  the current v1.0.0. This is a roadmap commitment, not a current feature
  gap.

---

## 14. Resources & Contact

| Channel | Link |
|---|---|
| Official Website | https://hexatech.tech |
| Documentation | https://docs.hexatech.tech/mova |
| GitHub | https://github.com/hexatech/mova |
| Packagist | https://packagist.org/packages/hexatech/mova |
| Discord | https://discord.gg/hexatech |
| Support | support@hexatech.tech |
| Business/Licensing | hello@hexatech.tech |

---

*This document was compiled based on the technical specification "Hexatech
MOVA Framework Complete Ecosystem 2026" uploaded by the user. © 2026
Hexaverse Technology (Hexatech) — Akmal Raditya Wijaya.*

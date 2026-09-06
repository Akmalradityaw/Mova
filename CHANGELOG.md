# Changelog

All notable changes to MOVA Framework are documented here.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.0.0] — Stable

First production-ready release. Zero production dependencies (PHP 8.2+ only),
315 passing tests across 28 suites in the zero-dependency runner.

### Added
- **RBAC (config-driven)**: `Gate` (`hasRole`/`can`, `*` wildcard), `HasRoles`
  trait, `role:`/`can:` route middleware, `@role`/`@can` `.glass` directives,
  `AuthManager::hasRole/can` proxies, `users.role` column plus a follow-up
  `add_role_to_users` migration for existing installs.
- **Helpers**: `db()` connection helper, `method_field()` for form spoofing
  (paired with `@method()` + `Request` verb spoofing).
- **Active multi-tenancy**: `TenantManager` (subdomain/header/fixed resolvers),
  per-tenant database connections with `{tenant}` patterns, `TenantServiceProvider`
  (`tenant` binding), `tenant()`/`tenant_prefix()` helpers,
  `ResolveTenantMiddleware` (`tenant` alias), `migrate`/`migrate:fresh`/
  `migrate:rollback`/`migrate:status`/`db:seed --tenant=ID`.
- **Model relations**: `belongsTo`/`hasMany`, `Model::with()` eager loading
  (constant queries, N+1-proof), `QueryBuilder::whereIn`, lazy loading via
  dynamic properties, `newFromBuilder()`.
- **Cache layer**: `Cache` (file/array drivers, TTL, remember/forever/flush),
  `CacheServiceProvider`, `cache()` helper, `config/cache.php`.
- **File uploads**: `UploadedFile` (`isValid/store/extension/size`), `Request::file()`
  returns objects, `Request::allFiles()`, `file`/`mimes`/`max(KB)` validation rules.
- **Validation**: `sometimes` semantics, `Validator::extend()` custom rules.
- **View directives**: `@foreach`/`@for`/`@while`, `@method()`, `@dump`/`@dd`,
  `@role`/`@can`.
- **Database**: `Connection::transaction()` (map and list formats; rolls back
  on any `Throwable`), driver-aware `Blueprint` (`id()`/`unique()` compile
  per MySQL/SQLite/PostgreSQL).

### Changed (breaking)
- `Request::file()` now returns `?UploadedFile` instead of `?array`.
- `QueryBuilder::first()` return type widened `?array` → `mixed` (returns
  hydrated models when `setModel()` is used).
- `Model::__get()` lazy-loads relation methods; accessing a non-relation
  method as a property throws `LogicException`.
- Route middleware support `alias:param,param` syntax (`role:admin,editor`);
  `Stack` forwards extra params (ignored by 2-argument middleware).
- `users` migration gains a nullable `role` column.

### Fixed
- `Blueprint::id()` generated non-autoincrement keys on SQLite
  (`find()` returned null after insert); `unique()` emitted MySQL-only SQL.
- Session cookie artifact (`mova_remember=*`) no longer written to CWD.
- `verse tinker` silently ignored piped STDIN (notably on Windows):
  non-TTY input is now routed to the built-in evaluator; the fallback
  shell also seeds `$app`/`$db`/`$session` scope like PsySH.
- `verse tinker --exec="...;"` runs a one-line snippet without entering
  the REPL (scripting-friendly); null results render explicitly instead
  of printing nothing; plain prompt on Windows fixes
  ever-widening readline spacing from ANSI-colored prompts.

## [0.9.0] — Pre-stable

Baseline: routing, `.glass` engine, validation, session auth, events, sync
queue, migrations/seeders, `verse` CLI, test suite (249 tests).

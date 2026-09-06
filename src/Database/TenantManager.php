<?php

namespace Mova\Database;

use Mova\Application;
use Mova\Http\Request;

class TenantManager
{
    protected ?string $current = null;
    protected array $connections = [];
    protected ?string $databasePattern = null;

    public function __construct(protected Application $app, protected array $overrides = [])
    {
    }

    public function enabled(): bool
    {
        $value = $this->setting('enabled', false);

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }

    /**
     * Resolve the tenant for the given request and set it as current.
     * Untrusted input (Host header) never throws — it falls back to default.
     */
    public function resolve(?Request $request = null): string
    {
        if (!$this->enabled()) {
            return $this->switchTo($this->defaultTenant());
        }

        $id = match ($this->setting('resolver', 'subdomain')) {
            'header' => $request?->header($this->setting('header', 'X-Tenant-ID')),
            'fixed' => $this->defaultTenant(),
            default => $this->subdomain($request),
        };

        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]+$/', $id)) {
            $id = $this->defaultTenant();
        }

        return $this->switchTo($id);
    }

    /**
     * Explicitly switch to a tenant. Throws on empty/invalid identifiers.
     */
    public function switchTo(?string $tenant): string
    {
        if ($tenant === null || trim($tenant) === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $tenant)) {
            throw new TenantNotFoundException('Invalid tenant identifier.');
        }

        return $this->current = $tenant;
    }

    public function current(): ?string
    {
        return $this->current;
    }

    /**
     * Get (and cache) the database connection for a tenant.
     */
    public function connection(?string $tenant = null): Connection
    {
        $tenant ??= $this->current ?? $this->defaultTenant();
        $this->switchTo($tenant);

        if (!isset($this->connections[$tenant])) {
            $config = $this->baseConfig();
            $config['database'] = $this->databaseFor($tenant);

            if (($config['driver'] ?? 'mysql') === 'sqlite') {
                $dir = dirname($config['database']);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0755, true);
                }
            }

            $this->connections[$tenant] = new Connection($config);
        }

        return $this->connections[$tenant];
    }

    public function purge(?string $tenant = null): void
    {
        if ($tenant === null) {
            $this->connections = [];

            return;
        }

        unset($this->connections[$tenant]);
    }

    /**
     * Key prefix isolating cache/session entries per tenant.
     */
    public function prefix(?string $tenant = null): string
    {
        return 'tenant_' . ($tenant ?? $this->current ?? $this->defaultTenant()) . '_';
    }

    /**
     * Override the database name pattern at runtime (useful for tests).
     */
    public function setDatabasePattern(string $pattern): void
    {
        $this->databasePattern = $pattern;
        $this->purge();
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        return $this->overrides[$key] ?? $this->app->config('database.tenant.' . $key, $default);
    }

    protected function defaultTenant(): string
    {
        return (string) $this->setting('default', 'public');
    }

    protected function baseConfig(): array
    {
        $config = $this->app->config('database.connections.tenant', []);

        if (!is_array($config)) {
            $config = [];
        }

        // Runtime template override, e.g. ['connection' => ['driver' => 'sqlite']].
        if (isset($this->overrides['connection']) && is_array($this->overrides['connection'])) {
            $config = array_merge($config, $this->overrides['connection']);
        }

        // MySQL requires a charset; the tenant template may omit it.
        return $config + ['charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci'];
    }

    protected function databaseFor(string $tenant): string
    {
        if (($this->baseConfig()['driver'] ?? 'mysql') === 'sqlite') {
            $sqlitePath = $this->setting('sqlite_path');
            if (is_string($sqlitePath) && $sqlitePath !== '') {
                return str_replace('{tenant}', $tenant, $sqlitePath);
            }
        }

        $pattern = $this->databasePattern ?? (string) $this->setting('database', 'mova_tenant_{tenant}');

        return str_replace('{tenant}', $tenant, $pattern);
    }

    protected function subdomain(?Request $request): ?string
    {
        $host = strtolower((string) ($request?->header('Host') ?? ''));
        $host = explode(':', $host)[0];
        $parts = array_values(array_filter(explode('.', $host)));

        if (count($parts) < 3) {
            return null;
        }

        // www.acme.example.com → acme
        return $parts[0] === 'www' ? ($parts[1] ?? null) : $parts[0];
    }
}

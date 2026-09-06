<?php

namespace Mova\Auth;

use Mova\Application;

class AuthManager
{
    protected Application $app;
    protected SessionGuard $guard;
    protected $provider;
    protected ?Gate $gate = null;

    public function __construct(Application $app, SessionGuard $guard)
    {
        $this->app = $app;
        $this->guard = $guard;
        $this->provider = null;
    }

    /**
     * Set user provider (model class).
     */
    public function setProvider(string $providerClass): void
    {
        $this->provider = new $providerClass();
        $this->app->getContainer()->instance('auth.provider', $this->provider);
    }

    /**
     * Get guard instance.
     */
    public function guard(): SessionGuard
    {
        return $this->guard;
    }

    // ─── Proxy methods ───────────────────────

    public function attempt(array $credentials, bool $remember = false): bool
    {
        return $this->guard->attempt($credentials, $remember);
    }

    public function login(Authenticatable $user): void
    {
        $this->guard->login($user);
    }

    public function logout(): void
    {
        $this->guard->logout();
    }

    public function user(): ?Authenticatable
    {
        return $this->guard->user();
    }

    public function check(): bool
    {
        return $this->guard->check();
    }

    public function guest(): bool
    {
        return $this->guard->guest();
    }

    public function id(): int|string|null
    {
        return $this->guard->id();
    }

    /**
     * Check the current (or given) user has a role.
     */
    public function hasRole(string $role, mixed $user = null): bool
    {
        return $this->gate()->hasRole($user ?? $this->user(), $role);
    }

    /**
     * Check the current (or given) user has a permission.
     */
    public function can(string $permission, mixed $user = null): bool
    {
        return $this->gate()->can($user ?? $this->user(), $permission);
    }

    protected function gate(): Gate
    {
        return $this->gate ??= new Gate($this->app);
    }
}
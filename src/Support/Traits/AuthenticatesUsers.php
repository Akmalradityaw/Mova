<?php

namespace Mova\Support\Traits;

use Mova\Auth\Authenticatable;

trait AuthenticatesUsers
{
    protected string $authPasswordField = 'password';
    protected string $authNameField = 'name';

    /**
     * Get auth identifier.
     */
    public function getAuthIdentifier(): int|string|null
    {
        $primaryKey = $this->primaryKey ?? 'id';
        return $this->{$primaryKey} ?? null;
    }

    /**
     * Get auth password hash.
     */
    public function getAuthPassword(): ?string
    {
        return $this->{$this->authPasswordField} ?? null;
    }

    /**
     * Get display name.
     */
    public function getAuthName(): string
    {
        return $this->{$this->authNameField} ?? 'User';
    }

    /**
     * Find by credentials (email/username).
     */
    public function findByCredentials(array $credentials): ?self
    {
        $result = static::query()
            ->where('email', '=', $credentials['email'] ?? '')
            ->first();

        if (!$result) return null;

        $instance = new static();
        foreach ($result as $key => $value) {
            $instance->{$key} = $value;
        }

        return $instance;
    }

    /**
     * Find by ID.
     */
    public function findById(int|string $id): ?self
    {
        $result = static::query()
            ->where($this->primaryKey ?? 'id', '=', $id)
            ->first();

        if (!$result) return null;

        $instance = new static();
        foreach ($result as $key => $value) {
            $instance->{$key} = $value;
        }

        return $instance;
    }

    /**
     * Set password (hash automatically).
     */
    public function setPassword(string $plainPassword): void
    {
        $this->{$this->authPasswordField} = password_hash($plainPassword, PASSWORD_BCRYPT);
    }

    /**
     * Verify plain password against hash.
     */
    public function verifyPassword(string $plainPassword): bool
    {
        return password_verify($plainPassword, $this->getAuthPassword());
    }

    // ─── Remember token ───────────────────────

    /**
     * Get the "remember me" token.
     */
    public function getRememberToken(): ?string
    {
        return $this->remember_token ?? null;
    }

    /**
     * Set the "remember me" token on this instance.
     */
    public function setRememberToken(string $token): void
    {
        $this->remember_token = $token;
    }

    /**
     * Persist a new "remember me" token for the given identifier.
     */
    public function updateRememberToken(int|string $identifier, ?string $token): void
    {
        static::query()
            ->where($this->primaryKey ?? 'id', '=', $identifier)
            ->update(['remember_token' => $token]);
    }

    /**
     * Find a user by its "remember me" token.
     */
    public function findByRememberToken(string $token): ?self
    {
        $result = static::query()
            ->where('remember_token', '=', $token)
            ->first();

        if (!$result) return null;

        $instance = new static();
        foreach ($result as $key => $value) {
            $instance->{$key} = $value;
        }

        return $instance;
    }
}
<?php

namespace Mova\Auth;

interface Authenticatable
{
    /**
     * Get identifier for user.
     */
    public function getAuthIdentifier(): int|string|null;

    /**
     * Get user password hash.
     */
    public function getAuthPassword(): ?string;

    /**
     * Get user display name.
     */
    public function getAuthName(): string;
}
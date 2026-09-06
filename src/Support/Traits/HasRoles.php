<?php

namespace Mova\Support\Traits;

trait HasRoles
{
    /**
     * Attribute holding the user's role(s). Override in the model
     * or override getRoles() entirely for custom sources.
     */
    protected string $rolesAttribute = 'role';

    /**
     * Get the user's roles as a list.
     */
    public function getRoles(): array
    {
        $raw = $this->{$this->rolesAttribute} ?? [];

        if (is_string($raw)) {
            $raw = array_map('trim', explode(',', $raw));
        }

        return array_values(array_unique(array_filter(
            (array) $raw,
            fn ($role) => $role !== '' && $role !== null
        )));
    }

    public function hasRole(string $role): bool
    {
        return app('auth')->hasRole($role, $this);
    }

    public function can(string $permission): bool
    {
        return app('auth')->can($permission, $this);
    }
}

<?php

namespace Mova\Auth;

use Mova\Application;

class Gate
{
    public function __construct(protected Application $app)
    {
    }

    /**
     * All defined roles with their permissions.
     */
    public function roles(): array
    {
        return $this->app->config('auth.roles', []);
    }

    /**
     * Permissions granted to a role.
     */
    public function permissionsFor(string $role): array
    {
        $permissions = $this->roles()[$role] ?? [];

        return array_values(array_unique((array) $permissions));
    }

    /**
     * Resolve a user's roles. Precedence: getRoles() method override,
     * then the `role` attribute, then the `auth.user_roles` config map.
     */
    public function userRoles(mixed $user): array
    {
        if ($user === null) {
            return [];
        }

        if (is_object($user) && method_exists($user, 'getRoles')) {
            $roles = array_values(array_unique(array_filter((array) $user->getRoles())));
            if (!empty($roles)) {
                return $roles;
            }
        }

        $map = $this->roleMap();
        foreach ($this->userKeys($user) as $key) {
            if (isset($map[$key])) {
                return array_values(array_unique((array) $map[$key]));
            }
        }

        return [];
    }

    public function hasRole(mixed $user, string $role): bool
    {
        return in_array($role, $this->userRoles($user), true);
    }

    public function can(mixed $user, string $permission): bool
    {
        if ($user === null) {
            return false;
        }

        foreach ($this->userRoles($user) as $role) {
            $permissions = $this->permissionsFor($role);
            if (in_array('*', $permissions, true) || in_array($permission, $permissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Explicit role assignments, keyed by user identifier or email.
     * Separated for testability.
     */
    protected function roleMap(): array
    {
        return $this->app->config('auth.user_roles', []);
    }

    /**
     * Lookup keys identifying a user for the role map.
     */
    protected function userKeys(mixed $user): array
    {
        $keys = [];

        if (!is_object($user)) {
            return [(string) $user];
        }

        if (method_exists($user, 'getAuthIdentifier')) {
            $id = $user->getAuthIdentifier();
            if ($id !== null && $id !== '') {
                $keys[] = (string) $id;
            }
        }

        foreach (['email', 'name'] as $attribute) {
            try {
                $value = $user->{$attribute} ?? null;
            } catch (\Throwable) {
                $value = null;
            }
            if (is_scalar($value) && $value !== '') {
                $keys[] = (string) $value;
            }
        }

        return $keys;
    }
}

<?php

namespace Mova\Auth;

use Mova\Http\Session\Session;

class SessionGuard
{
    protected Session $session;
    protected ?Authenticatable $user = null;
    protected bool $loggedOut = false;

    public const REMEMBER_COOKIE = 'mova_remember';
    public const REMEMBER_LIFETIME = 2592000;

    public function __construct(Session $session)
    {
        $this->session = $session;
    }

    /**
     * Attempt login with credentials.
     */
    public function attempt(array $credentials, bool $remember = false): bool
    {
        $user = $this->getProvider()->findByCredentials($credentials);

        if (!$user || !$this->hasValidCredentials($user, $credentials)) {
            return false;
        }

        $this->login($user, $remember);
        return true;
    }

    /**
     * Login user instance.
     */
    public function login(Authenticatable $user, bool $remember = false): void
    {
        $this->user = $user;
        $this->session->put('_auth_user', $user->getAuthIdentifier());
        $this->session->regenerate();

        if ($remember) {
            $this->updateRememberCookie($user);
        } else {
            $this->forgetRememberCookie();
        }
    }

    /**
     * Logout current user.
     */
    public function logout(): void
    {
        $id = $this->session->get('_auth_user') ?? $this->id();

        $this->user = null;
        $this->loggedOut = true;
        $this->session->put('_auth_user', null);
        $this->session->regenerate();

        $this->forgetRememberCookie();

        if ($id !== null) {
            $provider = $this->getProvider();

            if (method_exists($provider, 'updateRememberToken')) {
                $provider->updateRememberToken($id, null);
            }
        }
    }

    /**
     * Get current user.
     */
    public function user(): ?Authenticatable
    {
        if ($this->loggedOut) return null;
        
        if ($this->user !== null) return $this->user;

        $id = $this->session->get('_auth_user');
        if (!$id) {
            return $this->loginViaRememberCookie();
        }

        $this->user = $this->getProvider()->findById($id);
        return $this->user;
    }

    /**
     * Check if user is already logged in.
     */
    public function check(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Check if user is not yet logged in.
     */
    public function guest(): bool
    {
        return !$this->check();
    }

    /**
     * Get user ID.
     */
    public function id(): int|string|null
    {
        return $this->user()?->getAuthIdentifier();
    }

    protected function hasValidCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = $credentials['password'] ?? null;
        $hashedPassword = $user->getAuthPassword();

        return password_verify($password, $hashedPassword);
    }

    /**
     * Try to authenticate a user via the "remember me" cookie.
     */
    protected function loginViaRememberCookie(): ?Authenticatable
    {
        $cookie = $_COOKIE[self::REMEMBER_COOKIE] ?? null;

        if (!$cookie) {
            return null;
        }

        [$id, $token] = array_pad(explode('|', (string) $cookie, 2), 2, null);

        if ($id === null || $token === null) {
            return null;
        }

        $provider = $this->getProvider();

        if (!method_exists($provider, 'findByRememberToken')) {
            return null;
        }

        $user = $provider->findByRememberToken($token);

        if (!$user || (string) $user->getAuthIdentifier() !== (string) $id) {
            $this->forgetRememberCookie();

            return null;
        }

        // Persist the login into the session and rotate the cookie token.
        $this->session->put('_auth_user', $user->getAuthIdentifier());
        $this->updateRememberCookie($user);

        return $this->user = $user;
    }

    /**
     * Generate a new remember token and store it in a long-lived cookie.
     */
    protected function updateRememberCookie(Authenticatable $user): void
    {
        $token = bin2hex(random_bytes(32));
        $provider = $this->getProvider();

        if (method_exists($provider, 'setRememberToken')) {
            $provider->setRememberToken($token);
        }

        if (method_exists($provider, 'updateRememberToken')) {
            $provider->updateRememberToken($user->getAuthIdentifier(), $token);
        }

        $value = $user->getAuthIdentifier() . '|' . $token;

        setcookie(self::REMEMBER_COOKIE, $value, time() + self::REMEMBER_LIFETIME, '/', '', false, true);
    }

    /**
     * Expire the "remember me" cookie.
     */
    protected function forgetRememberCookie(): void
    {
        if (!isset($_COOKIE[self::REMEMBER_COOKIE])) {
            return;
        }

        setcookie(self::REMEMBER_COOKIE, '', time() - 3600, '/', '', false, true);
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }

    protected function getProvider()
    {
        return app('auth.provider');
    }
}
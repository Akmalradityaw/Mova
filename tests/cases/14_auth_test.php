<?php

/**
 * Case: Auth
 *
 * Tests SessionGuard login/logout/check/guest/id + AuthManager proxy
 * + AuthenticatesUsers::verifyPassword + provider binding.
 */

use Mova\Auth\AuthManager;
use Mova\Auth\Authenticatable;
use Mova\Auth\SessionGuard;
use Mova\Http\Session\Session;
use Mova\Tests\Runner;
use Mova\Support\Traits\AuthenticatesUsers;

$app = app_boot(false);

// ─── Fake provider for guard ─────────────

class FakeUser implements Authenticatable
{
    public function __construct(public int $id = 7, public string $name = 'Tester')
    {
    }

    public function getAuthIdentifier(): int|string|null
    {
        return $this->id;
    }

    public function getAuthPassword(): ?string
    {
        return password_hash('secret123', PASSWORD_BCRYPT);
    }

    public function getAuthName(): string
    {
        return $this->name;
    }
}

class FakeUserProvider
{
    public function findByCredentials(array $credentials): ?FakeUser
    {
        return isset($credentials['email']) ? new FakeUser(7, 'Tester') : null;
    }

    public function findById(int|string $id): ?FakeUser
    {
        return $id == 7 ? new FakeUser(7, 'Tester') : null;
    }
}

// ─── Class using the trait ───────────────────

class FakeAuthUser implements Authenticatable
{
    use AuthenticatesUsers;

    public function __construct(public int $id = 1)
    {
    }

    public function getAuthIdentifier(): int|string|null
    {
        return $this->id;
    }

    public function getAuthPassword(): ?string
    {
        return password_hash('pass123', PASSWORD_BCRYPT);
    }

    public function getAuthName(): string
    {
        return 'FakeAuthUser';
    }
}

return [
    'initial guard: guest, check false' => function () use ($app) {
        $path = storage_path('framework/sessions');
        recursive_rmdir($path);
        $session = new Session($path);
        $session->start();

        $guard = new SessionGuard($session);
        $app->getContainer()->instance('auth.provider', new FakeUserProvider());

        Runner::assertTrue($guard->guest());
        Runner::assertFalse($guard->check());
        Runner::assertNull($guard->user());
        Runner::assertNull($guard->id());
    },

    'login() set user + session identifier + regenerate id' => function () use ($app) {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->setId('auth-login-pre');
        $session->start();

        $guard = new SessionGuard($session);
        $app->getContainer()->instance('auth.provider', new FakeUserProvider());

        $user = new FakeUser(7, 'Tester');
        $guard->login($user);

        Runner::assertTrue($guard->check());
        Runner::assertFalse($guard->guest());
        Runner::assertSame($user, $guard->user());
        Runner::assertSame(7, $guard->id());
        Runner::assertSame(7, $session->get('_auth_user'));
        Runner::assertNotSame('auth-login-pre', $session->getId(), 'login must regenerate session ID');
    },

    'logout() resets user + null session' => function () use ($app) {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();

        $guard = new SessionGuard($session);
        $app->getContainer()->instance('auth.provider', new FakeUserProvider());

        $guard->login(new FakeUser(7));
        Runner::assertTrue($guard->check());

        $guard->logout();
        Runner::assertFalse($guard->check());
        Runner::assertTrue($guard->guest());
        Runner::assertNull($guard->id());
    },

    'attempt() valid credentials -> login success' => function () use ($app) {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();

        $guard = new SessionGuard($session);
        $app->getContainer()->instance('auth.provider', new FakeUserProvider());

        $ok = $guard->attempt(['email' => 'a@b.com', 'password' => 'secret123']);
        Runner::assertTrue($ok);
        Runner::assertTrue($guard->check());
    },

    'attempt() invalid credentials -> fails' => function () use ($app) {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();

        $guard = new SessionGuard($session);
        $app->getContainer()->instance('auth.provider', new FakeUserProvider());

        $ok = $guard->attempt(['password' => 'secret123']);
        Runner::assertFalse($ok);
        Runner::assertTrue($guard->guest());
    },

    'AuthManager proxies methods to guard' => function () use ($app) {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();

        $guard = new SessionGuard($session);
        $app->getContainer()->instance('auth.provider', new FakeUserProvider());

        $manager = new AuthManager(app(), $guard);
        $manager->login(new FakeUser(7, 'Tester'));

        Runner::assertTrue($manager->check());
        Runner::assertFalse($manager->guest());
        Runner::assertSame(7, $manager->id());
        Runner::assertInstanceOf(FakeUser::class, $manager->user());

        $manager->logout();
        Runner::assertFalse($manager->check());
    },

    'AuthManager::setProvider initializes provider in container' => function () use ($app) {
        $path = storage_path('framework/sessions');
        $session = new Session($path);
        $session->start();

        $guard = new SessionGuard($session);
        $manager = new AuthManager(app(), $guard);
        $manager->setProvider(FakeUserProvider::class);

        Runner::assertInstanceOf(FakeUserProvider::class, app('auth.provider'));
    },

    'auth() helper returns AuthManager' => function () use ($app) {
        Runner::assertInstanceOf(AuthManager::class, auth());
    },

    'AuthenticatesUsers::verifyPassword correct/wrong' => function () use ($app) {
        $user = new FakeAuthUser(1);
        Runner::assertTrue($user->verifyPassword('pass123'));
        Runner::assertFalse($user->verifyPassword('wrong'));
    },
];

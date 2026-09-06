<?php

/**
 * Case: RBAC — Gate, middleware & directives (config-driven roles).
 *
 * Covers role resolution precedence, wildcard permissions, guest denial,
 * parameterized middleware via the Stack and the Router, and the
 * @role / @can view directives.
 */

use Mova\Auth\Authenticatable;
use Mova\Auth\AuthManager;
use Mova\Auth\Gate;
use Mova\Auth\SessionGuard;
use Mova\Http\Middleware\Stack;
use Mova\Http\Request;
use Mova\Http\Response;
use Mova\Http\Session\Session;
use Mova\Routing\Route;
use Mova\Routing\Router;
use Mova\Support\Traits\HasRoles;
use Mova\Tests\Runner;
use Mova\Application;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\PermissionMiddleware;

$app = app_boot(false);

class RbacUser implements Authenticatable
{
    use HasRoles;

    public function __construct(
        public int|string $id = 1,
        public ?string $role = null,
        public string $email = 'rbac@example.com',
    ) {
    }

    public function getAuthIdentifier(): int|string|null
    {
        return $this->id;
    }

    public function getAuthPassword(): ?string
    {
        return null;
    }

    public function getAuthName(): string
    {
        return 'Rbac User';
    }
}

class RbacEditorOverride extends RbacUser
{
    public function getRoles(): array
    {
        return ['editor'];
    }
}

class RbacUserProvider
{
    public function __construct(private array $users = [])
    {
    }

    public function findByCredentials(array $credentials): ?RbacUser
    {
        return null;
    }

    public function findById(int|string $id): ?RbacUser
    {
        foreach ($this->users as $user) {
            if ((string) $user->id === (string) $id) {
                return $user;
            }
        }

        return null;
    }
}

function rbac_login(Application $app, ?RbacUser $user): SessionGuard
{
    $path = storage_path('test-tmp/rbac');
    recursive_rmdir($path);
    @mkdir($path, 0755, true);

    $session = new Session($path);
    $session->start();

    $guard = new SessionGuard($session);
    $app->getContainer()->instance('auth.provider', new RbacUserProvider($user ? [$user] : []));
    $app->getContainer()->instance('auth', new AuthManager($app, $guard));

    // Router binding (app_boot(false) skips it) + named login route
    // so route('login') resolves inside middleware.
    $router = Router::getInstance();
    $router->setKernel(new \Mova\Http\Kernel($app->getContainer()));
    $app->getContainer()->instance('router', $router);
    if (!$router->hasRoute('login')) {
        Route::get('/login', fn () => 'login page')->name('login');
    }

    if ($user !== null) {
        $guard->login($user);
    }

    return $guard;
}

function rbac_ok(Request $request): Response
{
    return Response::make('RBAC OK');
}

return [
    'Gate: admin wildcard grants everything' => function () use ($app) {
        $gate = new Gate($app);
        $admin = new RbacUser(1, 'admin');
        Runner::assertTrue($gate->hasRole($admin, 'admin'));
        Runner::assertFalse($gate->hasRole($admin, 'editor'));
        Runner::assertTrue($gate->can($admin, 'posts.edit'));
        Runner::assertTrue($gate->can($admin, 'anything.at.all'));
    },

    'Gate: editor and viewer permission matrix' => function () use ($app) {
        $gate = new Gate($app);
        $editor = new RbacUser(2, 'editor');
        $viewer = new RbacUser(3, 'viewer');

        Runner::assertTrue($gate->can($editor, 'posts.edit'));
        Runner::assertTrue($gate->can($editor, 'posts.view'));
        Runner::assertFalse($gate->can($editor, 'users.manage'));
        Runner::assertTrue($gate->can($viewer, 'posts.view'));
        Runner::assertFalse($gate->can($viewer, 'posts.edit'));
    },

    'Gate: guest (null) has nothing' => function () use ($app) {
        $gate = new Gate($app);
        Runner::assertSame([], $gate->userRoles(null));
        Runner::assertFalse($gate->hasRole(null, 'admin'));
        Runner::assertFalse($gate->can(null, 'posts.view'));
    },

    'HasRoles: comma string and array parsing' => function () {
        $multi = new RbacUser(4, 'admin, editor');
        Runner::assertSame(['admin', 'editor'], $multi->getRoles());

        $none = new RbacUser(5, null);
        Runner::assertSame([], $none->getRoles());
    },

    'HasRoles: getRoles() override wins over attribute' => function () use ($app) {
        $gate = new Gate($app);
        $user = new RbacEditorOverride(6, 'viewer');
        Runner::assertSame(['editor'], $gate->userRoles($user));
        Runner::assertTrue($gate->can($user, 'posts.edit'));
        Runner::assertFalse($gate->can($user, 'posts.view') && $gate->hasRole($user, 'viewer'));
    },

    'Gate: user_roles config map fallback' => function () use ($app) {
        $gate = new class($app) extends Gate {
            protected function roleMap(): array
            {
                return ['mapped@example.com' => ['editor']];
            }
        };
        $user = new RbacUser(7, null, 'mapped@example.com');
        Runner::assertSame(['editor'], $gate->userRoles($user));
        Runner::assertTrue($gate->can($user, 'posts.edit'));
    },

    'AuthManager proxies hasRole/can for current user' => function () use ($app) {
        rbac_login($app, new RbacUser(8, 'editor'));
        Runner::assertTrue(auth()->check());
        Runner::assertTrue(auth()->hasRole('editor'));
        Runner::assertFalse(auth()->hasRole('admin'));
        Runner::assertTrue(auth()->can('posts.create'));
        Runner::assertFalse(auth()->can('users.manage'));
    },

    'RoleMiddleware: guest redirected to login' => function () use ($app) {
        rbac_login($app, null);
        $resp = (new RoleMiddleware())->handle(make_request('GET', '/x'), 'rbac_ok', 'admin');
        Runner::assertSame(302, $resp->getStatusCode());
        Runner::assertSame(route('login'), $resp->getHeaders()['Location'] ?? null);
    },

    'RoleMiddleware: matching role passes, other role 403' => function () use ($app) {
        rbac_login($app, new RbacUser(9, 'editor'));
        $ok = (new RoleMiddleware())->handle(make_request('GET', '/x'), 'rbac_ok', 'admin', 'editor');
        Runner::assertSame(200, $ok->getStatusCode());
        Runner::assertSame('RBAC OK', $ok->getContent());

        $denied = (new RoleMiddleware())->handle(make_request('GET', '/x'), 'rbac_ok', 'admin');
        Runner::assertSame(403, $denied->getStatusCode());
    },

    'PermissionMiddleware: can() gate enforced' => function () use ($app) {
        rbac_login($app, new RbacUser(10, 'viewer'));
        $ok = (new PermissionMiddleware())->handle(make_request('GET', '/x'), 'rbac_ok', 'posts.view');
        Runner::assertSame(200, $ok->getStatusCode());

        $denied = (new PermissionMiddleware())->handle(make_request('GET', '/x'), 'rbac_ok', 'posts.edit');
        Runner::assertSame(403, $denied->getStatusCode());
    },

    'Stack forwards alias params to middleware' => function () use ($app) {
        rbac_login($app, new RbacUser(11, 'admin'));
        $stack = new Stack($app->getContainer());
        $stack->add([RoleMiddleware::class . ':admin,editor']);
        $resp = $stack->run(make_request('GET', '/x'), 'rbac_ok');
        Runner::assertSame(200, $resp->getStatusCode());
    },

    'Router resolves role: alias with params end-to-end' => function () use ($app) {
        $router = Router::getInstance();
        $router->setKernel(new \Mova\Http\Kernel($app->getContainer()));
        Route::get('/rbac-admin', fn () => 'ADMIN OK')->middleware(['auth', 'role:admin']);

        rbac_login($app, new RbacUser(12, 'editor'));
        $denied = $router->dispatch(make_request('GET', '/rbac-admin'));
        Runner::assertSame(403, $denied->getStatusCode());

        rbac_login($app, new RbacUser(13, 'admin'));
        $ok = $router->dispatch(make_request('GET', '/rbac-admin'));
        Runner::assertSame(200, $ok->getStatusCode());
        Runner::assertSame('ADMIN OK', $ok->getContent());
    },

    'View @role/@can compile to auth checks' => function () {
        $view = app('view');
        $method = new ReflectionMethod($view, 'compile');
        $compiled = $method->invoke($view, "@role('admin')A@endrole @can('posts.edit')B@endcan");

        Runner::assertStringContains("auth()->hasRole('admin')", $compiled);
        Runner::assertStringContains("auth()->can('posts.edit')", $compiled);
        Runner::assertStringContains('endif', $compiled);
    },
];

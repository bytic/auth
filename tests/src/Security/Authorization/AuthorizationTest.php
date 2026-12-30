<?php

namespace ByTIC\Auth\Tests\Security\Authorization;

use ByTIC\Auth\AuthServiceProvider;
use ByTIC\Auth\Tests\AbstractTest;
use ByTIC\Auth\Tests\Fixtures\Security\OwnerVoter;
use ByTIC\Auth\Tests\Fixtures\Users\MemoryCookieEngine;
use ByTIC\Auth\Tests\Fixtures\Users\MemoryUsers;
use ByTIC\Auth\Tests\Fixtures\Users\RolesUser;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Records\Locator\ModelLocator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\RememberMeToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Class AuthorizationTest
 * @package ByTIC\Auth\Tests\Security\Authorization
 */
class AuthorizationTest extends AbstractTest
{
    protected MemoryUsers $users;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        MemoryCookieEngine::$cookie = null;
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        MemoryCookieEngine::$cookie = null;
        parent::tearDown();
    }

    public function test_guest_has_no_permissions()
    {
        $this->boot();

        self::assertNull(app('security.token_storage')->getToken());
        self::assertFalse(auth()->isGranted('ROLE_USER'));
        self::assertFalse(auth()->isGranted('IS_AUTHENTICATED'));
        self::assertTrue(auth()->isGranted('PUBLIC_ACCESS'));
    }

    public function test_user_in_the_session()
    {
        $_SESSION['users'] = ['id' => 5];
        $this->boot(['role_hierarchy' => ['ROLE_ADMIN' => ['ROLE_EDITOR', 'ROLE_USER']]]);
        $this->users->rows[5] = RolesUser::make(5, ['ROLE_ADMIN']);

        self::assertTrue(auth()->isGranted('ROLE_ADMIN'));
        self::assertTrue(auth()->isGranted('ROLE_EDITOR'));
        self::assertFalse(auth()->isGranted('ROLE_OTHER'));
        self::assertTrue(auth()->isGranted('IS_AUTHENTICATED_FULLY'));
        self::assertSame($this->users->rows[5], app('security.token_storage')->getToken()->getUser());
    }

    public function test_changed_roles_are_used()
    {
        $_SESSION['users'] = ['id' => 5];
        $this->boot();
        $user = $this->users->rows[5] = RolesUser::make(5, ['ROLE_ADMIN']);
        self::assertTrue(auth()->isGranted('ROLE_ADMIN'));

        $user->roles = ['ROLE_USER'];

        self::assertFalse(auth()->isGranted('ROLE_ADMIN'));
    }

    public function test_user_that_is_only_filled_in_is_a_guest()
    {
        $this->boot();
        $this->users->getCurrent()->writeData(['id' => 5, 'email' => 'user5@example.com']);

        self::assertFalse(auth()->isGranted('IS_AUTHENTICATED'));
    }

    public function test_user_from_the_cookie_is_not_fully_authenticated()
    {
        MemoryCookieEngine::$cookie = ['id' => 5];
        $this->boot();
        $user = $this->users->rows[5] = RolesUser::make(5);

        self::assertTrue(auth()->isGranted('ROLE_USER'));
        self::assertTrue(auth()->isGranted('IS_AUTHENTICATED_REMEMBERED'));
        self::assertFalse(auth()->isGranted('IS_AUTHENTICATED_FULLY'));
        self::assertInstanceOf(RememberMeToken::class, app('security.token_storage')->getToken());

        // The next request finds the user in the session
        $this->boot();
        $this->users->rows[5] = $user;
        self::assertTrue(auth()->isGranted('ROLE_USER'));
        self::assertFalse(auth()->isGranted('IS_AUTHENTICATED_FULLY'));

        // Saving the profile is not a sign in
        $this->users->setAndSaveCurrent($user);
        self::assertFalse(auth()->isGranted('IS_AUTHENTICATED_FULLY'));

        $this->users->setCurrentRemembered(false);
        self::assertTrue(auth()->isGranted('IS_AUTHENTICATED_FULLY'));
    }

    public function test_sign_out_removes_the_permissions()
    {
        $this->boot();
        $user = $this->users->rows[5] = RolesUser::make(5);
        app('auth.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        $user->authenticated(true);
        $this->users->setAndSaveCurrent($user);
        self::assertTrue(auth()->isGranted('ROLE_USER'));

        $this->users->setAndSaveCurrent(null);

        self::assertFalse(auth()->isGranted('ROLE_USER'));
        self::assertNull(auth()->currentToken());
        self::assertFalse($this->users->getCurrent()->authenticated());
        self::assertArrayNotHasKey('users', $_SESSION);
    }

    public function test_another_current_user_replaces_the_token()
    {
        $this->boot();
        $admin = RolesUser::make(1, ['ROLE_ADMIN']);
        app('auth.token_storage')->setToken(new UsernamePasswordToken($admin, 'main', $admin->getRoles()));
        self::assertTrue(auth()->isGranted('ROLE_ADMIN'));

        $user = RolesUser::make(5);
        $user->authenticated(true);
        $this->users->setAndSaveCurrent($user);

        self::assertFalse(auth()->isGranted('ROLE_ADMIN'));
        self::assertTrue(auth()->isGranted('ROLE_USER'));
    }

    public function test_reading_the_session_keeps_the_token_of_an_authenticator()
    {
        $_SESSION['users'] = ['id' => 5];
        $this->boot();
        $this->users->rows[5] = RolesUser::make(5);
        $api = RolesUser::make(9, ['ROLE_API']);
        app('auth.token_storage')->setToken(new UsernamePasswordToken($api, 'main', $api->getRoles()));

        self::assertSame(5, $this->users->getCurrent()->id);
        self::assertTrue(auth()->isGranted('ROLE_API'));
        self::assertFalse(auth()->isGranted('ROLE_USER'));
    }

    public function test_cleared_storage_does_not_use_the_current_user()
    {
        $_SESSION['users'] = ['id' => 5];
        $this->boot();
        $this->users->rows[5] = RolesUser::make(5);

        app('security.token_storage')->setToken(null);

        self::assertFalse(auth()->isGranted('ROLE_USER'));
    }

    public function test_voters()
    {
        $_SESSION['users'] = ['id' => 5];
        $this->boot(['voters' => [OwnerVoter::class]]);
        $this->users->rows[5] = RolesUser::make(5);

        self::assertTrue(auth()->isGranted('edit', (object) ['owner' => 5]));
        self::assertFalse(auth()->isGranted('edit', (object) ['owner' => 6]));
        self::assertFalse(auth()->isGranted('edit'));
    }

    public function test_wrong_voter()
    {
        $this->boot(['voters' => [\stdClass::class]]);

        $this->expectException(\InvalidArgumentException::class);
        auth()->isGranted('edit');
    }

    public function test_wrong_strategy()
    {
        $this->boot(['strategy' => 'any']);

        $this->expectException(\InvalidArgumentException::class);
        auth()->isGranted('edit');
    }

    public function test_services_of_the_application_are_kept()
    {
        $own = new class () implements AuthorizationCheckerInterface {
            public function isGranted($attribute, $subject = null, $accessDecision = null): bool
            {
                return $attribute === 'own';
            }
        };
        $container = Container::getInstance();
        $container->set('security.authorization_checker', $own);
        $this->boot([], $container);

        self::assertSame($own, app('security.authorization_checker'));
        self::assertSame($own, app(AuthorizationCheckerInterface::class));
        self::assertTrue(auth()->isGranted('own'));
    }

    public function test_nothing_is_added_next_to_the_security_bundle()
    {
        $container = Container::getInstance();
        if (!$container instanceof ContainerInterface) {
            self::markTestSkipped('This version of bytic/container cannot load Symfony bundles.');
        }
        $container->setParameter('security.role_hierarchy.roles', []);
        $this->boot([], $container);

        self::assertFalse(Container::getInstance()->has('security.authorization_checker'));
        self::assertFalse(app('events')->hasListeners(KernelEvents::EXCEPTION));
    }

    public function test_attribute_on_a_controller()
    {
        if (!class_exists(IsGranted::class)) {
            self::markTestSkipped('Symfony 6.2 added the attribute.');
        }
        $_SESSION['users'] = ['id' => 5];
        $this->boot();
        $this->users->rows[5] = RolesUser::make(5);
        $controller = new class () {
            #[IsGranted('ROLE_USER')]
            public function user()
            {
            }

            #[IsGranted('ROLE_ADMIN')]
            public function admin()
            {
            }
        };

        $this->dispatchArguments([$controller, 'user']);

        $this->expectException(AccessDeniedException::class);
        $this->dispatchArguments([$controller, 'admin']);
    }

    public function test_denied_access_is_a_403()
    {
        $this->boot();
        $event = new ExceptionEvent(
            \Mockery::mock(HttpKernelInterface::class),
            new Request(),
            HttpKernelInterface::MAIN_REQUEST,
            $exception = new AccessDeniedException('No.')
        );
        app('events')->dispatch($event, KernelEvents::EXCEPTION);

        self::assertInstanceOf(AccessDeniedHttpException::class, $event->getThrowable());
        self::assertSame(403, $event->getThrowable()->getStatusCode());
        self::assertSame($exception, $event->getThrowable()->getPrevious());
    }

    protected function dispatchArguments(callable $controller): void
    {
        app('events')->dispatch(new ControllerArgumentsEvent(
            \Mockery::mock(HttpKernelInterface::class),
            $controller,
            [],
            new Request(),
            HttpKernelInterface::MAIN_REQUEST
        ), KernelEvents::CONTROLLER_ARGUMENTS);
    }

    protected function boot(array $authorization = [], ?Container $container = null): void
    {
        $container = $container ?? \Nip\Container\Utility\Container::container(true);
        $container->set('inflector', \Nip\Inflector\Inflector::instance());
        $container->set('config', new Config(['auth' => ['authorization' => $authorization]]));
        $container->set('events', new EventDispatcher());

        $this->users = new MemoryUsers();
        ModelLocator::instance()->getModelRegistry()->set('users', $this->users);
        ModelLocator::instance()->getModelRegistry()->set(MemoryUsers::class, $this->users);

        $provider = new AuthServiceProvider();
        $provider->setContainer($container);
        $provider->register();
        $provider->boot();
    }
}

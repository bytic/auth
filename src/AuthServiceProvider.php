<?php

namespace ByTIC\Auth;

use ByTIC\Auth\Manager\AuthManager;
use ByTIC\Auth\Security\Authentication\Token\Storage\CurrentUserTokenStorage;
use ByTIC\Auth\Security\Authorization\AccessDecisionManagerFactory;
use ByTIC\Auth\Security\Core\Encoder\EncoderFactory;
use ByTIC\Auth\Security\EventListener\AuthorizationListener;
use ByTIC\Auth\Services\JWTManager;
use ByTIC\EventDispatcher\Dispatcher\EventDispatcher;
use Nip\Config\Config;
use Nip\Container\ServiceProviders\Providers\AbstractSignatureServiceProvider;
use Nip\Container\ServiceProviders\Providers\BootableServiceProviderInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\User\InMemoryUserChecker;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Guard\GuardAuthenticatorHandler;

/**
 * Class AuthServiceProvider
 * @package ByTIC\Auth
 */
class AuthServiceProvider extends AbstractSignatureServiceProvider implements BootableServiceProviderInterface
{
    public const USER_PROVIDER = 'auth.user_provider';
    public const ENCODERS_FACTORY = 'auth.encoders_factory';
    public const ENCODER = 'auth.encoder';
    public const JWT_MANAGER = 'auth.jwt.manager';
    public const AUTHENTICATOR_MANAGER = 'security.authenticator.manager';

    /**
     * The ids of Symfony's SecurityBundle. AbstractController uses the first two.
     */
    public const AUTHORIZATION_CHECKER = 'security.authorization_checker';
    public const TOKEN_STORAGE = 'security.token_storage';
    public const ACCESS_DECISION_MANAGER = 'security.access.decision_manager';

    /**
     * @inheritdoc
     */
    public function provides(): array
    {
        return [
            'auth',
            self::USER_PROVIDER,
            'auth.user_checker',
            'auth.token_storage',
            'auth.guard_handler',
            'auth.provider_manager',
            self::ENCODERS_FACTORY,
            self::ENCODER,
            self::JWT_MANAGER,
            self::AUTHENTICATOR_MANAGER,
        ];
    }

    /**
     * @inheritdoc
     */
    public function register()
    {
        $this->registerManager();
        $this->registerUserProvider();
        $this->registerUserChecker();
        $this->registerGuardHandler();
        $this->registerTokenStorage();
        $this->registerEncoderFactory();
        $this->registerEncoder();
        $this->registerJwtManager();
    }

    /**
     * Adds the permission checks, except where the application or a bundle has its own.
     *
     * They are not in provides(): services are registered when first used, so the ones here
     * could hide those of an application provider that is registered later.
     */
    public function boot()
    {
        $container = $this->getContainer();
        if ($container instanceof ContainerInterface && $container->hasParameter('security.role_hierarchy.roles')) {
            // Symfony's SecurityBundle is installed and does all of this
            return;
        }

        foreach ($this->authorizationServices() as $id => $service) {
            if (!$container->has($id)) {
                $container->share($id, $service);
            }
        }

        if ($container->has('events')) {
            $listener = new AuthorizationListener(function () use ($container) {
                return $container->get(self::AUTHORIZATION_CHECKER);
            });
            $events = $container->get('events');
            // The priorities are those of Symfony. Closures, because older versions of
            // bytic/event-dispatcher do not accept [object, method].
            $events->addListener(
                KernelEvents::CONTROLLER_ARGUMENTS,
                static function (ControllerArgumentsEvent $event) use ($listener) {
                    $listener->onControllerArguments($event);
                },
                20
            );
            $events->addListener(
                KernelEvents::EXCEPTION,
                static function (ExceptionEvent $event) use ($listener) {
                    $listener->onException($event);
                },
                1
            );
        }
    }

    /**
     * @return array<string, \Closure>
     */
    protected function authorizationServices(): array
    {
        $container = $this->getContainer();

        return [
            self::TOKEN_STORAGE => function () use ($container) {
                return new CurrentUserTokenStorage(
                    $container->get('auth.token_storage'),
                    config('auth.authorization.users', 'users')
                );
            },
            self::ACCESS_DECISION_MANAGER => function () use ($container) {
                $config = config('auth.authorization', []);

                return AccessDecisionManagerFactory::create(
                    $config instanceof Config ? $config->toArray() : (array) $config,
                    [$container, 'get']
                );
            },
            self::AUTHORIZATION_CHECKER => function () use ($container) {
                return new AuthorizationChecker(
                    $container->get(self::TOKEN_STORAGE),
                    $container->get(self::ACCESS_DECISION_MANAGER)
                );
            },
            TokenStorageInterface::class => function () use ($container) {
                return $container->get(self::TOKEN_STORAGE);
            },
            AuthorizationCheckerInterface::class => function () use ($container) {
                return $container->get(self::AUTHORIZATION_CHECKER);
            },
        ];
    }

    protected function registerManager()
    {
        $this->getContainer()->share(
            'auth',
            function () {
                return new AuthManager(
                    null,
                    $this->getContainer()->get('auth.token_storage'),
                    $this->getContainer()->has('events') ? $this->getContainer()->get('events') : new EventDispatcher(),
                    'main'
                );
            }
        );
        $this->getContainer()->alias('auth', self::AUTHENTICATOR_MANAGER);
    }

    /**
     * Register a resolver for the authenticated user.
     *
     * @return void
     */
    protected function registerUserProvider()
    {
        $this->getContainer()->share(
            self::USER_PROVIDER,
            function () {
                return $this->getContainer()->get('auth')->userProvider();
            }
        );
    }

    /**
     * Register a resolver for the authenticated user.
     *
     * @return void
     */
    protected function registerUserChecker()
    {
        $this->getContainer()->share(
            'auth.user_checker',
            function () {
                return new InMemoryUserChecker();
            }
        );
    }

    protected function registerGuardHandler()
    {
        $this->getContainer()->share(
            'auth.guard_handler',
            function () {
                if (!class_exists(GuardAuthenticatorHandler::class)) {
                    throw new \LogicException('The auth.guard_handler service requires symfony/security-guard.');
                }

                return new GuardAuthenticatorHandler($this->getContainer()->get('auth.token_storage'));
            }
        );
    }

    protected function registerTokenStorage()
    {
        $this->getContainer()->share(
            'auth.token_storage',
            function () {
                return new TokenStorage();
            }
        );
    }

    protected function registerEncoderFactory()
    {
        $this->getContainer()->share(
            self::ENCODERS_FACTORY,
            function () {
                $encoders = config("auth.encoders", [
                    UserInterface::class => [
                        'algorithm' => 'auto',
                        'hash_algorithm' => 'sha256',
                        'cost' => 12,
                    ],
                ]);

                return new EncoderFactory($encoders instanceof Config ? $encoders->toArray() : $encoders);
            }
        );
    }

    protected function registerEncoder()
    {
        $this->getContainer()->share(
            self::ENCODER,
            function () {
                return new UserPasswordHasher(app('auth.encoders_factory'));
            }
        );
    }

    protected function registerJwtManager()
    {
        $this->getContainer()->share(
            self::JWT_MANAGER,
            function () {
                return new JWTManager();
            }
        );
    }
}

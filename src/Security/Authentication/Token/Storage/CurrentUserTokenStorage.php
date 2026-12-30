<?php

namespace ByTIC\Auth\Security\Authentication\Token\Storage;

use Nip\Records\Locator\ModelLocator;
use Symfony\Component\Security\Core\Authentication\Token\RememberMeToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Gives Symfony's security classes the user that the users manager keeps between requests.
 *
 * The token of an authenticator (a sign in, or a JWT) comes first. Without one, the token is
 * made for the current user of the manager, if that user is authenticated.
 */
class CurrentUserTokenStorage implements TokenStorageInterface
{
    public const FIREWALL = 'main';

    protected TokenStorageInterface $storage;

    /**
     * @var string|object|null
     */
    protected $users;

    protected ?TokenInterface $currentToken = null;

    protected bool $cleared = false;

    /**
     * @param string|object|null $users The users manager, or its name for the ModelLocator.
     *                                  Null uses only the tokens of authenticators.
     */
    public function __construct(TokenStorageInterface $storage, $users = 'users')
    {
        $this->storage = $storage;
        $this->users = $users;
    }

    public function getToken(): ?TokenInterface
    {
        $token = $this->storage->getToken();
        if ($token !== null || $this->cleared) {
            return $token;
        }

        return $this->currentUserToken();
    }

    public function setToken(?TokenInterface $token = null): void
    {
        $this->cleared = $token === null;
        $this->storage->setToken($token);
    }

    protected function currentUserToken(): ?TokenInterface
    {
        $manager = is_string($this->users) ? ModelLocator::get($this->users) : $this->users;
        if (!is_object($manager)) {
            return null;
        }

        $user = $manager->getCurrent();
        if (!is_object($user) || !method_exists($user, 'authenticated') || !$user->authenticated()) {
            return null;
        }
        if (!$user instanceof UserInterface) {
            throw new \LogicException(sprintf('The user class "%s" must implement "%s".', get_class($user), UserInterface::class));
        }

        $remembered = method_exists($manager, 'isCurrentRemembered') && $manager->isCurrentRemembered();
        if (
            $this->currentToken === null
            || $this->currentToken->getUser() !== $user
            || $this->currentToken->getRoleNames() !== $user->getRoles()
            || $this->currentToken instanceof RememberMeToken !== $remembered
        ) {
            $this->currentToken = $remembered
                ? $this->createRememberMeToken($user)
                : new UsernamePasswordToken($user, static::FIREWALL, $user->getRoles());
        }

        return $this->currentToken;
    }

    protected function createRememberMeToken(UserInterface $user): RememberMeToken
    {
        // Symfony 7.2 removed the need for a secret
        $constructor = new \ReflectionMethod(RememberMeToken::class, '__construct');

        return $constructor->getNumberOfRequiredParameters() > 2
            ? new RememberMeToken($user, static::FIREWALL, bin2hex(random_bytes(16)))
            : new RememberMeToken($user, static::FIREWALL);
    }
}

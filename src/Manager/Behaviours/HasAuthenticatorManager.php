<?php

namespace ByTIC\Auth\Manager\Behaviours;

use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\Authentication\ExposeSecurityLevel;
use Symfony\Component\Security\Http\Authentication\AuthenticatorManager;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 *
 */
trait HasAuthenticatorManager
{
    /**
     * @var AuthenticatorManager
     */
    protected $manager;

    public function createManagerWith(
        ?iterable $authenticators,
        string $firewallName,
        ?LoggerInterface $logger = null,
        bool $eraseCredentials = true,
        bool $hideUserNotFoundExceptions = true,
        array $requiredBadges = []
    ) {
        $this->manager = function () use (
            $authenticators,
            $firewallName,
            $logger,
            $eraseCredentials,
            $hideUserNotFoundExceptions,
            $requiredBadges
        ) {
            $authenticators = $authenticators ?: [$this->authenticator()];
            $securityErrors = $hideUserNotFoundExceptions;

            if (class_exists(ExposeSecurityLevel::class)) {
                $securityErrors = $hideUserNotFoundExceptions
                    ? ExposeSecurityLevel::None
                    : ExposeSecurityLevel::All;
            }

            return new AuthenticatorManager(
                $authenticators,
                $this->tokenStorage,
                $this->eventDispatcher,
                $firewallName,
                $logger,
                $eraseCredentials,
                $securityErrors,
                $requiredBadges
            );
        };
    }

    public function manager()
    {
        if ($this->manager instanceof \Closure) {
            $this->manager = ($this->manager)();
        }
        return $this->manager;
    }

    /**
     * @param AuthenticatorManager $manager
     */
    public function setManager(AuthenticatorManager $manager)
    {
        $this->manager = $manager;
    }
}
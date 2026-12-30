<?php

namespace ByTIC\Auth\Security\EventListener;

use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\EventListener\IsGrantedAttributeListener;

/**
 * Does what Symfony's firewall does for permissions: checks the #[IsGranted] attributes of
 * controllers, and answers with a 403 when access is denied.
 */
class AuthorizationListener
{
    /**
     * @var callable(): AuthorizationCheckerInterface
     */
    protected $checker;

    /**
     * @param callable(): AuthorizationCheckerInterface $checker Called only when a controller has the attribute
     */
    public function __construct(callable $checker)
    {
        $this->checker = $checker;
    }

    public function onControllerArguments(ControllerArgumentsEvent $event): void
    {
        // Symfony before 6.2 has no such attribute
        if (!class_exists(IsGranted::class) || !$this->hasAttribute($event)) {
            return;
        }

        (new IsGrantedAttributeListener(($this->checker)()))->onKernelControllerArguments($event);
    }

    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if ($exception instanceof AccessDeniedException) {
            $event->setThrowable(new AccessDeniedHttpException($exception->getMessage(), $exception));
        }
    }

    protected function hasAttribute(ControllerArgumentsEvent $event): bool
    {
        foreach (array_keys($event->getAttributes()) as $class) {
            if (is_a($class, IsGranted::class, true)) {
                return true;
            }
        }

        return false;
    }
}

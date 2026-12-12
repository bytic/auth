<?php

namespace ByTIC\Auth\Manager\Behaviours;

use ByTIC\Auth\AuthServiceProvider;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\EventListener\CheckCredentialsListener;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 *
 */
trait HasEventDispatcher
{
    protected EventDispatcherInterface $eventDispatcher;

    /**
     * @param EventDispatcherInterface $eventDispatcher
     */
    public function setEventDispatcher(EventDispatcherInterface $eventDispatcher): void
    {
        $listener = new CheckCredentialsListener(app(AuthServiceProvider::ENCODERS_FACTORY));
        $eventDispatcher->addListener(
            CheckPassportEvent::class,
            static function (CheckPassportEvent $event) use ($listener) {
                $listener->checkPassport($event);
            }
        );
        $this->eventDispatcher = $eventDispatcher;
    }

    public function eventDispatcher(): EventDispatcherInterface
    {
        return $this->eventDispatcher;
    }
}

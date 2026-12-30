<?php

namespace ByTIC\Auth\Models\Users\Traits\Persistance;

use ByTIC\Auth\Models\Users\PersistentData\Engines\UserCookieEngine;
use ByTIC\Auth\Models\Users\Traits\Authentication\AuthenticationUserTrait as User;
use ByTIC\PersistentData\PersistentManagerTrait;

/**
 * Trait PersistentUsersTrait
 * @package ByTIC\Auth\Models\Users\Traits\Persistance
 */
trait PersistentUsersTrait
{
    use PersistentManagerTrait {
        savePersistCurrent as private savePersistCurrentInEngines;
    }

    /**
     * @param $item
     * @return $this
     */
    public function savePersistCurrent($item)
    {
        if (is_object($item)) {
            $this->renewSessionIdFor($item);
        }

        return $this->savePersistCurrentInEngines($item);
    }

    /**
     * Gives the session a new id when another user signs in, so that an id somebody
     * knew before the sign in is useless after it (session fixation).
     */
    protected function renewSessionIdFor($item): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }
        $engine = $this->getPersistentDataEngine('session');
        $data = $engine ? $engine->getData() : null;
        $currentId = is_object($data) ? $data->id : ($data['id'] ?? null);
        if ((string) $currentId !== (string) $item->id) {
            session_regenerate_id(true);
        }
    }

    /**
     * @param User $item
     */
    public function beforeSetCurrent($item)
    {
        $item->authenticated(true);
    }

    /**
     * @return \Nip\Records\Record|User
     */
    public function getCurrentDefault()
    {
        return $this->getNew();
    }

    /**
     * @return array
     */
    protected function getPersistentDataEnginesTypes()
    {
        return ['session', UserCookieEngine::class];
    }
}
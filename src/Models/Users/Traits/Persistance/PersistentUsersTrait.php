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
        initCurrent as private initCurrentFromEngines;
    }

    /**
     * True while the current user is read from the session or from a cookie
     */
    private bool $restoringCurrent = false;

    protected function initCurrent()
    {
        $this->restoringCurrent = true;
        try {
            $this->initCurrentFromEngines();
        } finally {
            $this->restoringCurrent = false;
        }
    }

    /**
     * True if the current user came back with the remember-me cookie, and has not signed in since.
     */
    public function isCurrentRemembered(): bool
    {
        return !empty($_SESSION[$this->rememberedSessionKey()]);
    }

    /**
     * Called when the current user proves who they are, for example with a password.
     */
    public function setCurrentRemembered(bool $remembered): void
    {
        if ($remembered) {
            $_SESSION[$this->rememberedSessionKey()] = true;
        } else {
            unset($_SESSION[$this->rememberedSessionKey()]);
        }
    }

    private function rememberedSessionKey(): string
    {
        return $this->getTable() . '.remembered';
    }

    /**
     * @param $item
     * @return $this
     */
    public function savePersistCurrent($item)
    {
        if (!$this->restoringCurrent) {
            $this->forgetTokenOfOtherUser($item);
        }

        if (!is_object($item)) {
            $this->setCurrentRemembered(false);
        } elseif (!$this->isInSession($item)) {
            $this->setCurrentRemembered($this->restoringCurrent);
            $this->renewSessionIdFor($item);
        }

        $this->savePersistCurrentInEngines($item);
        if (!is_object($item) && $this->current === null) {
            // Without this, getCurrent() would find the user again and undo the sign out
            $this->current = $this->getCurrentDefault();
        }

        return $this;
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
        if (!$this->isInSession($item)) {
            session_regenerate_id(true);
        }
    }

    private function isInSession($item): bool
    {
        $engine = $this->getPersistentDataEngine('session');
        $data = $engine ? $engine->getData() : null;
        $currentId = is_object($data) ? $data->id : ($data['id'] ?? null);

        return (string) $currentId === (string) $item->id;
    }

    /**
     * After a sign out, or when another user of this manager becomes the current one, the token
     * of the previous user must not give permissions any more.
     */
    private function forgetTokenOfOtherUser($item): void
    {
        if (!function_exists('app') || !app()->has('auth.token_storage')) {
            return;
        }
        $storage = app('auth.token_storage');
        $token = $storage->getToken();
        $user = $token ? $token->getUser() : null;
        if (!is_object($user) || !is_a($user, $this->getModel())) {
            return;
        }
        if (!is_object($item) || (string) $item->id !== (string) $user->id) {
            $storage->setToken(null);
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

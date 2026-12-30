<?php

namespace ByTIC\Auth\Tests\Fixtures\Users;

use ByTIC\PersistentData\Engines\AbstractEngine;

/**
 * Stands for the remember-me cookie
 */
class MemoryCookieEngine extends AbstractEngine
{
    public static $cookie = null;

    protected $name = 'cookies';

    protected function generateData()
    {
        return self::$cookie;
    }

    protected function saveData($data)
    {
        self::$cookie = $data;
    }

    public function removeCurrentModel()
    {
        self::$cookie = null;
    }
}

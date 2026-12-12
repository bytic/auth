<?php

namespace ByTIC\Auth\Tests\Legacy;

use PHPUnit\Framework\TestCase;

class LegacyAutoloadTest extends TestCase
{
    public function testLegacyClassesAreInTheComposerClassmap(): void
    {
        /** @var array<class-string, string> $classMap */
        $classMap = require dirname(__DIR__, 3) . '/vendor/composer/autoload_classmap.php';

        foreach ([
            \ByTIC\Auth\Security\Guard\Firewall\GuardListenerFactory::class,
            \ByTIC\Auth\Security\Guard\Provider\AuthenticationProviderFactory::class,
            \ByTIC\Auth\Legacy\Security\Guard\GuardAuthenticatorInvoker::class,
            \ByTIC\Auth\Models\Traits\PersistentCurrent::class,
            \ByTIC\Auth\Legacy\Models\Users\AuthenticationUserTrait::class,
            \ByTIC\Auth\Services\JwtClock::class,
        ] as $class) {
            self::assertArrayHasKey($class, $classMap);
        }
    }
}

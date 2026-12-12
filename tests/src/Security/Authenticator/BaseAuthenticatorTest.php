<?php

namespace ByTIC\Auth\Tests\Security\Authenticator;

use ByTIC\Auth\Security\Authenticator\BaseAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class BaseAuthenticatorTest extends TestCase
{
    public function testStartReturnsUnauthorizedResponse(): void
    {
        $authenticator = new BaseAuthenticator($this->createMock(UserProviderInterface::class));

        self::assertSame(
            Response::HTTP_UNAUTHORIZED,
            $authenticator->start(new Request())->getStatusCode()
        );
    }
}

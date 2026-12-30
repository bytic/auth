<?php

namespace ByTIC\Auth\Tests\Models\Users\Traits;

use ByTIC\Auth\Models\Users\PersistentData\Engines\UserCookieEngine;
use ByTIC\Auth\Tests\AbstractTest;
use ByTIC\Auth\Tests\Fixtures\Users\User;
use ByTIC\Auth\Tests\Fixtures\Users\Users;
use Nip\Records\Locator\ModelLocator;

/**
 * Class AbstractUsersTraitTest
 * @package ByTIC\Auth\Tests\Models\Users\Traits
 */
class AbstractUsersTraitTest extends AbstractTest
{
    public function testGetCurrentBlank()
    {
        $users = new Users();

        $current = $users->getCurrent();
        self::assertInstanceOf(User::class, $current);
        self::assertEmpty($current->id);
        self::assertFalse($current->isInDB());
        self::assertFalse($current->authenticated());
    }

    public function testGetCurrentFromSession()
    {
        $data = [
            'id' => '9',
        ];
        $user = new User();
        $user->writeData($data);

        $users = \Mockery::mock(Users::class)->makePartial();
        $users->shouldReceive('findOne')->with(9)->andReturn($user);
        $users->shouldReceive('savePersistCurrent')->with($user);
        ModelLocator::set(get_class($users), $users);

        $_SESSION['users'] = $data;

        /** @var User $current */
        $current = $users->getCurrent();

        self::assertInstanceOf(User::class, $current);
        self::assertEquals(9, $current->getId());
        self::assertTrue($current->isInDB());
        self::assertTrue($current->authenticated());

        unset($_SESSION['users']);
    }

    public function testGetCurrentFromCookie()
    {
        $user = $this->currentFromCookie(fn ($engine, $user) => $engine->cookieFor($user));

        self::assertInstanceOf(User::class, $user);
        self::assertEquals(9, $user->id);
        self::assertTrue($user->authenticated());
    }

    /**
     * A signature such as "7e5..." after the dot must not be read as the exponent of a number.
     */
    public function testEverySignatureIsReadBack()
    {
        $engine = new class() extends UserCookieEngine {
            public function accepts($model, int $expires): bool
            {
                return $this->checkSaltedPassword($model, $this->sign($model, $expires));
            }
        };
        $engine->setVarName('users');
        $user = new User();
        $user->writeData(['id' => 9, 'password' => 'password']);

        for ($i = 1; $i <= 500; $i++) {
            self::assertTrue($engine->accepts($user, time() + 100 + $i));
        }
    }

    /**
     * @dataProvider invalidCookies
     */
    public function testInvalidCookieIsIgnored(\Closure $cookie)
    {
        self::assertFalse($this->currentFromCookie($cookie)->authenticated());
    }

    public static function invalidCookies(): array
    {
        return [
            'old md5 format' => [fn () => '9:' . md5('password')],
            'no signature' => [fn () => '9'],
            'expired' => [fn ($engine, $user) => $engine->cookieFor($user, time() - 1)],
            'longer expiry than signed' => [
                fn ($engine, $user) => preg_replace('/:\d+/', ':' . (time() + 999999), $engine->cookieFor($user)),
            ],
            'other secret' => [function ($engine, $user) {
                $_ENV['APP_SECRET'] = 'other';
                $value = $engine->cookieFor($user);
                $_ENV['APP_SECRET'] = 'secret';

                return $value;
            }],
        ];
    }

    private function currentFromCookie(\Closure $cookie): User
    {
        $_ENV['APP_SECRET'] = 'secret';
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 9;
        $user->password = 'password';

        $users = \Mockery::mock(Users::class)->makePartial();
        $user->shouldReceive('getManager')->andReturn($users);
        $users->shouldReceive('findOne')->with(9)->andReturn($user);
        $users->shouldReceive('getNew')->andReturn(new User());
        $users->shouldReceive('savePersistCurrent')->with($user);
        ModelLocator::set(get_class($users), $users);

        $engine = new class() extends UserCookieEngine {
            public function cookieFor($model, ?int $expires = null): string
            {
                return $model->id . ':' . $this->sign($model, $expires ?? time() + 60);
            }
        };
        $engine->setVarName('users');
        $_COOKIE['users'] = $cookie($engine, $user);

        try {
            return $users->getCurrent();
        } finally {
            unset($_COOKIE['users'], $_ENV['APP_SECRET']);
        }
    }

    /**
     * @runInSeparateProcess
     */
    public function testSessionIdChangesOnlyWhenAnotherUserSignsIn()
    {
        session_save_path(sys_get_temp_dir());
        session_start();
        $users = new class() extends Users {
            protected function getPersistentDataEnginesTypes()
            {
                return ['session'];
            }
        };
        $user = new User();
        $user->writeData(['id' => 9]);

        $before = session_id();
        $users->savePersistCurrent($user);
        $after = session_id();
        self::assertNotSame($before, $after);

        $users->savePersistCurrent($user);
        self::assertSame($after, session_id());
        session_destroy();
    }

    public function testGeneratedPassword()
    {
        $user = new User();
        self::assertMatchesRegularExpression('/^[a-z0-9]{12}$/', $user->generatePassword()->new_password);
    }
}

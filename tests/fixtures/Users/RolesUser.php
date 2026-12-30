<?php

namespace ByTIC\Auth\Tests\Fixtures\Users;

/**
 * A user with roles
 */
class RolesUser extends User
{
    public array $roles = ['ROLE_USER'];

    public function getRoles(): array
    {
        return $this->roles;
    }

    public static function make(int $id, array $roles = ['ROLE_USER']): self
    {
        $user = new self();
        $user->id = $id;
        $user->email = 'user' . $id . '@example.com';
        $user->roles = $roles;

        return $user;
    }
}

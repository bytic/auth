<?php

namespace ByTIC\Auth\Tests\Fixtures\Users;

/**
 * Users kept in memory instead of a database
 */
class MemoryUsers extends Users
{
    /** @var RolesUser[] */
    public array $rows = [];

    public function findOne($primary)
    {
        return $this->rows[$primary] ?? null;
    }

    public function getModel()
    {
        return RolesUser::class;
    }

    public function getNew($data = [])
    {
        return new RolesUser();
    }

    protected function getPersistentDataEnginesTypes()
    {
        return ['session', MemoryCookieEngine::class];
    }
}

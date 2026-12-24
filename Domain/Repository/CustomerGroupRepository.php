<?php

declare(strict_types=1);

namespace Cosmos\Customer\Domain\Repository;

use Cosmos\Customer\Domain\Model\CustomerGroup;

interface CustomerGroupRepository
{
    public function find(int $id): ?CustomerGroup;

    public function findByCode(string $code): ?CustomerGroup;

    public function save(CustomerGroup $group): CustomerGroup;

    public function delete(int $id): void;

    public function countCustomers(int $groupId): int;
}

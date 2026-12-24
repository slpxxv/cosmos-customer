<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;

final readonly class DeleteCustomerGroup
{
    public function __construct(private CustomerGroupRepository $groups) {}

    public function handle(int $id): void
    {
        $group = $this->groups->find($id) ?? throw new InvalidCustomer('Group not found.');
        if ($group->isDefault()) {
            throw new InvalidCustomer('The default group cannot be deleted.');
        }
        if ($this->groups->countCustomers($id) > 0) {
            throw new InvalidCustomer('Move the customers of this group to another one first.');
        }

        $this->groups->delete($id);
    }
}

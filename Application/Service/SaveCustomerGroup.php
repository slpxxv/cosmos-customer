<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use Cosmos\Customer\Domain\Model\CustomerGroup;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;

final readonly class SaveCustomerGroup
{
    public function __construct(private CustomerGroupRepository $groups) {}

    public function handle(?int $id, string $code, string $name): CustomerGroup
    {
        $existing = $this->groups->findByCode($code);
        if ($existing !== null && $existing->id !== $id) {
            throw new InvalidCustomer(sprintf('A group with code "%s" already exists.', $code));
        }

        if ($id === null) {
            return $this->groups->save(new CustomerGroup(null, $code, $name));
        }

        $group = $this->groups->find($id) ?? throw new InvalidCustomer('Group not found.');
        if ($group->isDefault() && $code !== $group->code()) {
            throw new InvalidCustomer('The code of the default group cannot change.');
        }
        $group->recode($code);
        $group->rename($name);

        return $this->groups->save($group);
    }
}

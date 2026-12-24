<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use Cosmos\Customer\Domain\Model\Customer;
use Cosmos\Customer\Domain\Model\CustomerGroup;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;

/** Sign-up from the storefront: always the default group. */
final readonly class RegisterCustomer
{
    public function __construct(
        private SaveCustomer $save,
        private CustomerGroupRepository $groups,
    ) {}

    public function handle(string $name, string $email, string $password): Customer
    {
        $group = $this->groups->findByCode(CustomerGroup::DEFAULT_CODE)
            ?? throw new InvalidCustomer('The default customer group is missing.');

        return $this->save->handle(null, $name, $email, $group->id, true, $password);
    }
}

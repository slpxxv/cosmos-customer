<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use Cosmos\Customer\Domain\Model\Customer;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;
use Cosmos\Customer\Domain\Repository\CustomerRepository;

final readonly class SaveCustomer
{
    public function __construct(
        private CustomerRepository $customers,
        private CustomerGroupRepository $groups,
        private ChangePassword $change,
    ) {}

    public function handle(?int $id, string $name, string $email, int $groupId, bool $active = true, ?string $password = null): Customer
    {
        if ($this->groups->find($groupId) === null) {
            throw new InvalidCustomer('Selected group does not exist.');
        }
        if ($this->customers->emailTaken($email, $id)) {
            throw new InvalidCustomer(sprintf('Email %s is already used.', $email));
        }

        if ($id === null) {
            if ($password === null || $password === '') {
                throw new InvalidCustomer('A password is required for new customers.');
            }
            $customer = new Customer(null, $name, $email, $groupId, $active);
        } else {
            $customer = $this->customers->find($id) ?? throw new InvalidCustomer('Customer not found.');
            $customer->rename($name);
            $customer->changeEmail($email);
            $customer->assignGroup($groupId);
            $active ? $customer->activate() : $customer->deactivate();
        }

        if ($id === null) {
            return $this->customers->save($customer, $password);
        }

        $saved = $this->customers->save($customer);
        if ($password !== null && $password !== '') {
            $this->change->handle($id, $password);
        }

        return $saved;
    }
}

<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Event\CustomerPasswordChanged;
use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class ChangePassword
{
    public function __construct(
        private CustomerRepository $customers,
        private Dispatcher $events,
    ) {}

    public function handle(int $id, string $password): void
    {
        $customer = $this->customers->find($id) ?? throw new InvalidCustomer('Customer not found.');
        $this->customers->save($customer, $password);
        $this->events->dispatch(new CustomerPasswordChanged($id, (string) $customer->publicId()));
    }
}

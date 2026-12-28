<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Event\CustomerDeleted;
use Cosmos\Customer\Domain\Event\CustomerDeleting;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

final readonly class DeleteCustomer
{
    public function __construct(
        private CustomerRepository $customers,
        private Dispatcher $events,
        private ConnectionInterface $db,
    ) {}

    public function handle(int $id): void
    {
        $customer = $this->customers->find($id);
        if ($customer === null) {
            return;
        }

        $this->db->transaction(function () use ($id, $customer): void {
            $this->events->dispatch(new CustomerDeleting($id, (string) $customer->publicId()));
            $this->customers->delete($id);
        });
        $this->events->dispatch(new CustomerDeleted($id, (string) $customer->publicId()));
    }
}

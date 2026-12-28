<?php

declare(strict_types=1);

namespace Cosmos\Customer\Domain\Repository;

use Cosmos\Customer\Domain\Model\Customer;

interface CustomerRepository
{
    public function find(int $id): ?Customer;

    public function findByPublicId(string $publicId): ?Customer;

    public function findByEmail(string $email): ?Customer;

    public function passwordHash(int $id): ?string;

    public function emailTaken(string $email, ?int $exceptId = null): bool;

    /** Persists the customer; $plainPassword is hashed when given. */
    public function save(Customer $customer, ?string $plainPassword = null): Customer;

    public function delete(int $id): void;
}

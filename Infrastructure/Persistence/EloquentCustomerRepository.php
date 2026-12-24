<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Persistence;

use Cosmos\Customer\Domain\Model\Customer;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

final class EloquentCustomerRepository implements CustomerRepository
{
    public function find(int $id): ?Customer
    {
        $record = CustomerRecord::query()->find($id);

        return $record ? $this->toDomain($record) : null;
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        return CustomerRecord::query()
            ->where('email', mb_strtolower(trim($email)))
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    public function save(Customer $customer, ?string $plainPassword = null): Customer
    {
        $record = $customer->id !== null ? CustomerRecord::query()->findOrFail($customer->id) : new CustomerRecord;
        $record->fill(Arr::except($customer->snapshot(), 'id'));
        if ($plainPassword !== null) {
            $record->password = $plainPassword;
            $record->setRememberToken(Str::random(60));
        }
        $record->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        CustomerRecord::query()->whereKey($id)->delete();
    }

    private function toDomain(CustomerRecord $record): Customer
    {
        return Customer::fromSnapshot([
            'id' => $record->id,
            'name' => $record->name,
            'email' => $record->email,
            'group_id' => $record->group_id,
            'is_active' => $record->is_active,
        ]);
    }
}

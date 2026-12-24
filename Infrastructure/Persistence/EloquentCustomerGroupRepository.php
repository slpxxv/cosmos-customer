<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Persistence;

use Cosmos\Customer\Domain\Model\CustomerGroup;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;
use Illuminate\Support\Arr;

final class EloquentCustomerGroupRepository implements CustomerGroupRepository
{
    public function find(int $id): ?CustomerGroup
    {
        $record = CustomerGroupRecord::query()->find($id);

        return $record ? $this->toDomain($record) : null;
    }

    public function findByCode(string $code): ?CustomerGroup
    {
        $record = CustomerGroupRecord::query()->where('code', $code)->first();

        return $record ? $this->toDomain($record) : null;
    }

    public function save(CustomerGroup $group): CustomerGroup
    {
        $record = $group->id !== null ? CustomerGroupRecord::query()->findOrFail($group->id) : new CustomerGroupRecord;
        $record->fill(Arr::except($group->snapshot(), 'id'))->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        CustomerGroupRecord::query()->whereKey($id)->delete();
    }

    public function countCustomers(int $groupId): int
    {
        return CustomerRecord::query()->where('group_id', $groupId)->count();
    }

    private function toDomain(CustomerGroupRecord $record): CustomerGroup
    {
        return CustomerGroup::fromSnapshot(['id' => $record->id, 'code' => $record->code, 'name' => $record->name]);
    }
}

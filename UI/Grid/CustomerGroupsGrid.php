<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\Customer\Infrastructure\Persistence\CustomerGroupRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CustomerGroupsGrid extends GridDefinition
{
    public function query(): Builder
    {
        return CustomerGroupRecord::query()->withCount('customers');
    }

    public function columns(): array
    {
        return [
            Column::make('code', __('Code'))->sortable()->filter(),
            Column::make('name', __('Name'))->sortable()->filter(),
            Column::make('customers_count', __('Customers'))->numeric(),
        ];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.customer-groups.edit', $row);
    }
}

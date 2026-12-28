<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\Customer\Infrastructure\Persistence\CustomerGroupRecord;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class CustomersGrid extends GridDefinition
{
    public function query(): Builder
    {
        return CustomerRecord::query()->with('group');
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')->sortable()->numeric(),
            Column::make('name', __('Name'))->sortable()->filter(),
            Column::make('email', __('Email'))->sortable()->filter(),
            Column::make('group_id', __('Group'))
                ->filter('select', CustomerGroupRecord::query()->orderBy('name')->pluck('name', 'id')->all())
                ->format(fn (CustomerRecord $c) => e($c->group?->name ?? '—')),
            Column::make('is_active', __('Status'))->sortable()
                ->filter('select', ['1' => __('Active'), '0' => __('Inactive')])
                ->badge([1 => [__('Active'), 'ok'], 0 => [__('Inactive'), 'off']]),
            Column::make('email_verified_at', __('Email verified'))->sortable()->datetime(),
            Column::make('created_at', __('Registered'))->sortable()->datetime(),
        ];
    }

    public function searchable(): array
    {
        return ['name', 'email'];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.customers.edit', $row);
    }
}

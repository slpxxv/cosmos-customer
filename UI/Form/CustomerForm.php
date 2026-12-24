<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Customer\Application\Service\SaveCustomer;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Cosmos\Customer\Infrastructure\Persistence\CustomerGroupRecord;
use Illuminate\Validation\Rules\Password;

final class CustomerForm extends FormDefinition
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly SaveCustomer $saveCustomer,
    ) {}

    public function id(): string
    {
        return 'customer-form';
    }

    public function title(): string
    {
        return __('Customer');
    }

    public function fields(?int $id): array
    {
        return [
            FormField::make('name', __('Name'))->rules(['required', 'string', 'max:255']),
            FormField::make('email', __('Email'))->type('email')->rules(['required', 'email', 'max:255']),
            FormField::make('password', __('New password'))->type('password')->rules(['nullable', 'string', Password::defaults()]),
            FormField::make('group_id', __('Group'))
                ->type('select', CustomerGroupRecord::query()->orderBy('name')->pluck('name', 'id')->all())
                ->rules(['required']),
            FormField::make('is_active', __('Active'))->type('toggle'),
        ];
    }

    public function load(?int $id): array
    {
        $customer = $id === null ? null : $this->customers->find($id);

        return $customer?->snapshot() ?? ['is_active' => true];
    }

    public function save(?int $id, array $data): int
    {
        return $this->saveCustomer->handle(
            $id, $data['name'], $data['email'], (int) $data['group_id'], (bool) $data['is_active'], $data['password'] ?? null,
        )->id;
    }
}

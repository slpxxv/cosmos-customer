<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Form;

use Cosmos\Backend\UI\Form\FormDefinition;
use Cosmos\Backend\UI\Form\FormField;
use Cosmos\Customer\Application\Service\SaveCustomerGroup;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;

final class CustomerGroupForm extends FormDefinition
{
    public function __construct(
        private readonly CustomerGroupRepository $groups,
        private readonly SaveCustomerGroup $saveGroup,
    ) {}

    public function id(): string
    {
        return 'group-form';
    }

    public function title(): string
    {
        return __('Customer group');
    }

    public function fields(?int $id): array
    {
        $isDefault = $id !== null && $this->groups->find($id)?->isDefault();

        return [
            FormField::make('code', __('Code'))->rules(['required', 'string', 'max:32'])
                ->comment(__('Used in layout "segment" conditions.'))->readonly($isDefault),
            FormField::make('name', __('Name'))->rules(['required', 'string', 'max:64']),
        ];
    }

    public function load(?int $id): array
    {
        return ($id === null ? null : $this->groups->find($id)?->snapshot()) ?? [];
    }

    public function save(?int $id, array $data): int
    {
        return $this->saveGroup->handle($id, $data['code'], $data['name'])->id;
    }
}

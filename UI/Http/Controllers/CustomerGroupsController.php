<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Customer\Application\Service\DeleteCustomerGroup;
use Cosmos\Customer\Domain\Model\CustomerGroup;
use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;
use Cosmos\Customer\UI\Form\CustomerGroupForm;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class CustomerGroupsController
{
    private const string MENU = 'Cosmos_Customer::groups';

    public function __construct(private Messages $messages, private CustomerGroupRepository $groups) {}

    public function index(): Page
    {
        return AdminPage::make('admin_customer_groups_index', __('Customer groups'), self::MENU);
    }

    public function create(): Page
    {
        return $this->form(null);
    }

    public function edit(int $group): Page
    {
        return $this->form($this->groups->find($group) ?? abort(404));
    }

    public function store(Request $request, FormHandler $forms, CustomerGroupForm $form): RedirectResponse
    {
        return $this->save($request, $forms, $form, null);
    }

    public function update(Request $request, FormHandler $forms, CustomerGroupForm $form, int $group): RedirectResponse
    {
        return $this->save($request, $forms, $form, $group);
    }

    public function destroy(DeleteCustomerGroup $delete, int $group): RedirectResponse
    {
        try {
            $delete->handle($group);
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back();
        }
        $this->messages->success(__('Group was deleted.'));

        return redirect()->route('admin.customer-groups.index');
    }

    private function form(?CustomerGroup $group): Page
    {
        return AdminPage::make('admin_customer_groups_edit', $group ? $group->name() : __('New group'), self::MENU)
            ->tap(function (Layout $layout) use ($group): void {
                $layout->getBlock('group.form')?->setData([
                    'record_id' => $group?->id,
                    'action' => $group ? route('admin.customer-groups.update', $group->id) : route('admin.customer-groups.store'),
                    'method' => $group ? 'PUT' : 'POST',
                ]);
                $group === null || $group->isDefault()
                    ? $layout->structure()->remove('group.delete')
                    : $layout->getBlock('group.delete')?->setData('url', route('admin.customer-groups.destroy', $group->id));
            });
    }

    private function save(Request $request, FormHandler $forms, CustomerGroupForm $form, ?int $id): RedirectResponse
    {
        try {
            $saved = $forms->submit($form, $id, $request->all());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput();
        }
        $this->messages->success(__('Group was saved.'));

        return redirect()->route('admin.customer-groups.edit', $saved);
    }
}

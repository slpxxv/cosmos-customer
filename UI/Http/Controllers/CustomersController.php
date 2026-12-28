<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Http\Controllers;

use Cosmos\Backend\Application\Service\Messages;
use Cosmos\Backend\UI\Form\FormHandler;
use Cosmos\Backend\UI\Http\AdminPage;
use Cosmos\Customer\Application\Service\DeleteCustomer;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Cosmos\Customer\UI\Form\CustomerForm;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final readonly class CustomersController
{
    private const string MENU = 'Cosmos_Customer::customers_all';

    public function __construct(private Messages $messages, private CustomerRepository $customers) {}

    public function index(): Page
    {
        return AdminPage::make('admin_customers_index', __('Customers'), self::MENU);
    }

    public function edit(int $customer): Page
    {
        $model = $this->customers->find($customer) ?? abort(404);

        return AdminPage::make('admin_customers_edit', $model->name(), self::MENU)
            ->tap(function (Layout $layout) use ($customer): void {
                $layout->getBlock('customer.form')?->setData([
                    'record_id' => $customer,
                    'action' => route('admin.customers.update', $customer),
                    'method' => 'PUT',
                ]);
                $layout->getBlock('customer.delete')?->setData('url', route('admin.customers.destroy', $customer));
            });
    }

    public function update(Request $request, FormHandler $forms, CustomerForm $form, int $customer): RedirectResponse
    {
        try {
            $forms->submit($form, $customer, $request->all());
        } catch (DomainException $e) {
            $this->messages->error($e->getMessage());

            return back()->withInput($request->except('password'));
        }
        $this->messages->success(__('Customer was saved.'));

        return redirect()->route('admin.customers.edit', $customer);
    }

    public function destroy(DeleteCustomer $delete, int $customer): RedirectResponse
    {
        $delete->handle($customer);
        $this->messages->success(__('Customer was deleted.'));

        return redirect()->route('admin.customers.index');
    }
}

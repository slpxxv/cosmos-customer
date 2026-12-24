<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Http\Controllers;

use Cosmos\Customer\Application\Service\RegisterCustomer;
use Cosmos\Customer\Infrastructure\Http\CurrentCustomer;
use Cosmos\Framework\View\Result\Page;
use DomainException;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Storefront sign-in, sign-up and account. None of these pages is cacheable. */
final readonly class AccountController
{
    public function __construct(private Factory $auth) {}

    public function login(Request $request): Page
    {
        return Page::make('customer_login_index')->title(__('Sign in'))
            ->tap(fn ($layout) => $layout->getBlock('customer.login')?->setData('status', $request->session()->get('status')));
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $credentials = ['email' => mb_strtolower($data['email']), 'password' => $data['password'], 'is_active' => true];
        if (! $this->auth->guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();

        return redirect()->route('customer.account');
    }

    public function register(): Page
    {
        return Page::make('customer_register_index')->title(__('Create an account'));
    }

    public function store(Request $request, RegisterCustomer $register): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        try {
            $customer = $register->handle($data['name'], $data['email'], $data['password']);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        $this->auth->guard('customer')->loginUsingId($customer->id);
        $request->session()->regenerate();

        return redirect()->route('customer.account');
    }

    public function account(Request $request, CurrentCustomer $current): Page|RedirectResponse
    {
        $customer = $current->get($request);
        if ($customer === null) {
            return redirect()->route('customer.login');
        }

        return Page::make('customer_account_index')
            ->title(__('My account'))
            ->tap(fn ($layout) => $layout->getBlock('customer.account')?->setData([
                'name' => $customer->name,
                'email' => $customer->email,
                'group' => $customer->group?->name,
            ]));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->auth->guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

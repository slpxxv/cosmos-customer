<?php

declare(strict_types=1);

namespace Cosmos\Customer\UI\Http\Controllers;

use Cosmos\Customer\Application\Service\PasswordRecovery;
use Cosmos\Framework\View\Result\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

/** "Forgot password" of the storefront. */
final readonly class PasswordController
{
    public function request(Request $request): Page
    {
        return Page::make('customer_password_request')->title(__('Forgot password'))
            ->tap(fn ($layout) => $layout->getBlock('customer.password_request')?->setData('status', $request->session()->get('status')));
    }

    public function email(Request $request, PasswordRecovery $recovery): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'email']])['email'];
        // After the response, so that its timing does not tell whether the account exists.
        defer(fn () => $recovery->sendLink($email));

        return redirect()->route('customer.password.request')
            ->with('status', __('If an account exists for this address, we have sent a link to it.'));
    }

    public function edit(Request $request, string $token): Page
    {
        return Page::make('customer_password_reset')->title(__('Set a new password'))
            ->tap(fn ($layout) => $layout->getBlock('customer.password_reset')?->setData([
                'token' => $token,
                'email' => (string) $request->query('email', ''),
            ]));
    }

    public function update(Request $request, PasswordRecovery $recovery): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if (! $recovery->reset($data['email'], $data['token'], $data['password'])) {
            throw ValidationException::withMessages(['email' => __('This link is invalid or has expired. Request a new one.')]);
        }

        return redirect()->route('customer.login')->with('status', __('Your password was changed. Sign in with the new one.'));
    }
}

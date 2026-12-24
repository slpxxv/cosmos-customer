<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Http;

use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Request;

/**
 * The signed-in customer. A deactivated account, or a password changed since
 * the session began, ends the sign-in.
 */
final readonly class CurrentCustomer
{
    public const string PASSWORD_HASH = 'customer_password_hash';

    public function __construct(private Factory $auth) {}

    public function get(Request $request): ?CustomerRecord
    {
        if (! $request->hasSession()) {
            return null;
        }

        $guard = $this->auth->guard('customer');
        $customer = $guard->user();
        if (! $customer instanceof CustomerRecord) {
            return null;
        }

        $hash = $request->session()->get(self::PASSWORD_HASH);
        if (! $customer->is_active || ($hash !== null && ! hash_equals($hash, $customer->getAuthPassword()))) {
            $guard->logout();

            return null;
        }

        return $customer;
    }
}

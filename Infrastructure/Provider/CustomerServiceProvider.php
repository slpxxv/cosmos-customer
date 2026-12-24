<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Provider;

use Cosmos\Customer\Infrastructure\Http\CurrentCustomer;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** Registers the "customer" guard. */
final class CustomerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $config = $this->app['config'];
        $config->set('auth.guards.customer', ['driver' => 'session', 'provider' => 'customers']);
        $config->set('auth.providers.customers', ['driver' => 'eloquent', 'model' => CustomerRecord::class]);
        $config->set('auth.passwords.customers', ['provider' => 'customers', 'table' => 'customer_password_resets', 'expire' => 60, 'throttle' => 60]);
    }

    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'customer' && request()->hasSession()) {
                request()->session()->put(CurrentCustomer::PASSWORD_HASH, $event->user->getAuthPassword());
            }
        });
    }
}

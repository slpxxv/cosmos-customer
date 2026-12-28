<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Provider;

use Cosmos\Customer\Infrastructure\Http\CurrentCustomer;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/** Registers the "customer" guard. Values already set in config/auth.php win. */
final class CustomerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $config = $this->app['config'];
        $defaults = [
            'auth.guards.customer' => ['driver' => 'session', 'provider' => 'customers'],
            'auth.providers.customers' => ['driver' => 'eloquent', 'model' => CustomerRecord::class],
            'auth.passwords.customers' => ['provider' => 'customers', 'table' => 'customer_password_resets', 'expire' => 60, 'throttle' => 60],
        ];
        foreach ($defaults as $key => $values) {
            $config->set($key, [...$values, ...(array) $config->get($key, [])]);
        }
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

<?php

declare(strict_types=1);

namespace Cosmos\Customer\Tests;

use Cosmos\Customer\Application\Service\ChangePassword;
use Cosmos\Customer\Application\Service\DeleteCustomer;
use Cosmos\Customer\Application\Service\EmailVerification;
use Cosmos\Customer\Application\Service\PasswordRecovery;
use Cosmos\Customer\Application\Service\RegisterCustomer;
use Cosmos\Customer\Application\Service\SaveCustomer;
use Cosmos\Customer\Domain\Event\CustomerDeleted;
use Cosmos\Customer\Domain\Event\CustomerDeleting;
use Cosmos\Customer\Domain\Event\CustomerPasswordChanged;
use Cosmos\Customer\Domain\Model\Customer;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Config\ScopeConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

final class IdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_customer_gets_a_public_id_that_never_changes(): void
    {
        $customer = $this->register();

        $this->assertTrue(Str::isUuid($customer->publicId()));
        $this->app->make(SaveCustomer::class)->handle($customer->id, 'Ola K', 'ola@example.com', $customer->groupId());
        $this->assertSame($customer->publicId(), CustomerRecord::firstOrFail()->public_id);
    }

    public function test_migration_fills_existing_customers(): void
    {
        $migration = require dirname(__DIR__).'/Infrastructure/Database/Migrations/2026_12_24_000100_add_public_id_and_verification_to_customers.php';
        $migration->down();
        foreach (['a@example.com', 'b@example.com'] as $email) {
            DB::table('customers')->insert(['group_id' => 1, 'name' => 'Old', 'email' => $email, 'password' => 'x']);
        }
        $migration->up();

        $ids = DB::table('customers')->pluck('public_id');
        $this->assertCount(2, $ids->filter(fn ($id) => Str::isUuid($id))->unique());
        $this->assertSame(0, DB::table('customers')->whereNotNull('email_verified_at')->count());
    }

    public function test_verification_link_confirms_the_address(): void
    {
        $customer = $this->register();
        $verification = $this->app->make(EmailVerification::class);
        $token = (string) $verification->token((int) $customer->id);

        $this->assertNull($verification->verify($token.'0'));
        $this->assertNull($verification->verify('nonsense'));
        $this->assertFalse($this->app->make(EmailVerification::class)->verify($token) === null);
        $this->assertNotNull($verification->verify($token));
        $this->assertNotNull(CustomerRecord::firstOrFail()->email_verified_at);
    }

    public function test_verification_link_stops_working_after_a_change_or_expiry(): void
    {
        $customer = $this->register();
        $verification = $this->app->make(EmailVerification::class);
        $token = (string) $verification->token((int) $customer->id);
        [$publicId, , $signature] = explode('.', $token);

        $this->assertNull($verification->verify($publicId.'.'.(time() - 5).'.'.$signature));
        $this->app->make(ChangePassword::class)->handle((int) $customer->id, 'another-password');
        $this->assertNull($verification->verify($token));
        $this->assertNull(CustomerRecord::firstOrFail()->email_verified_at);
    }

    public function test_password_reset_confirms_the_address_and_reports_the_change(): void
    {
        $this->register();
        Event::fake([CustomerPasswordChanged::class]);
        $sent = null;
        $recovery = $this->app->make(PasswordRecovery::class);
        $recovery->sendLink('ola@example.com', function (CustomerRecord $customer, string $token) use (&$sent): void {
            $sent = $token;
        });

        $this->assertTrue($recovery->reset('ola@example.com', (string) $sent, 'new-password1'));
        $this->assertNotNull(CustomerRecord::firstOrFail()->email_verified_at);
        Event::assertDispatchedTimes(CustomerPasswordChanged::class, 1);
    }

    public function test_deleting_announces_before_and_after(): void
    {
        $customer = $this->register();
        $seen = [];
        Event::listen(CustomerDeleting::class, function () use (&$seen): void {
            $seen[] = CustomerRecord::query()->count();
        });
        Event::listen(CustomerDeleted::class, function (CustomerDeleted $event) use (&$seen): void {
            $seen[] = CustomerRecord::query()->count();
            $seen[] = $event->publicId;
        });

        $this->app->make(DeleteCustomer::class)->handle((int) $customer->id);
        $this->app->make(DeleteCustomer::class)->handle((int) $customer->id);
        $this->assertSame([1, 0, $customer->publicId()], $seen);
    }

    public function test_storefront_pages_can_be_switched_off(): void
    {
        config(['cosmos.settings' => ['customer/storefront/enabled' => false]]);
        $this->app->make(ScopeConfig::class)->forget();
        $this->app->make(CacheManager::class)->flush('config');

        $this->get('/customer/login')->assertNotFound();
        $this->post('/customer/register', ['name' => 'A', 'email' => 'a@example.com', 'password' => 'password123'])->assertNotFound();
        $this->assertDatabaseCount('customers', 0);
    }

    private function register(): Customer
    {
        return $this->app->make(RegisterCustomer::class)->handle('Ola', 'ola@example.com', 'password123');
    }
}

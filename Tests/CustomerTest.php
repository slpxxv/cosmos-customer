<?php

declare(strict_types=1);

namespace Cosmos\Customer\Tests;

use Composer\InstalledVersions;
use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use Cosmos\Customer\Domain\Model\Customer;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class CustomerTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_sign_out_and_sign_in(): void
    {
        $this->get('/customer/register')->assertOk();
        $this->post('/customer/register', ['name' => 'Ola', 'email' => 'Ola@Example.com', 'password' => 'password123'])
            ->assertRedirect('/customer/account');
        $this->get('/customer/account')->assertOk()->assertSee('ola@example.com')->assertSee('General');

        $this->post('/customer/logout')->assertRedirect('/');
        $this->get('/customer/account')->assertRedirect('/customer/login');

        $this->post('/customer/login', ['email' => 'ola@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/customer/login', ['email' => 'OLA@example.com', 'password' => 'password123'])->assertRedirect('/customer/account');
    }

    public function test_deactivated_customer_is_signed_out(): void
    {
        $this->post('/customer/register', ['name' => 'Ola', 'email' => 'ola@example.com', 'password' => 'password123']);
        CustomerRecord::query()->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->get('/customer/account')->assertRedirect('/customer/login');
    }

    public function test_snapshot_round_trip_does_not_revalidate(): void
    {
        $data = ['id' => 7, 'name' => 'Old', 'email' => 'saved-under-older-rules', 'group_id' => 1, 'is_active' => true, 'public_id' => null, 'email_verified_at' => null];

        $this->assertSame($data, Customer::fromSnapshot($data)->snapshot());
        $this->expectException(InvalidCustomer::class);
        new Customer(7, 'Old', 'saved-under-older-rules', 1);
    }

    public function test_admin_manages_customers_and_modules_extend_the_grid(): void
    {
        // Modules are discovered before the test can change configuration, so add the fixture one here.
        require_once __DIR__.'/Fixtures/modules/Acme/GridExt/IdColumn.php';
        $cosmos = (string) InstalledVersions::getInstallPath('slpxxv/cosmos-framework');
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry(
            [$cosmos.'/modules', __DIR__.'/Fixtures/modules'],
            new ModuleState('/nonexistent'),
            packagePaths: [dirname(__DIR__)],
        ));

        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        $this->post('/admin/customer-groups', ['code' => 'vip', 'name' => 'VIP'])->assertRedirect();
        $this->assertDatabaseHas('customer_groups', ['code' => 'vip']);
        $this->post('/customer/register', ['name' => 'Ola', 'email' => 'ola@example.com', 'password' => 'password123']);
        $customer = CustomerRecord::firstOrFail();

        $this->get('/admin/customers')->assertOk()->assertSee('ola@example.com')->assertSee('External reference');
        $this->get("/admin/customers/{$customer->id}/edit")->assertOk();
        $this->put("/admin/customers/{$customer->id}", ['name' => 'Ola', 'email' => 'ola@example.com', 'group_id' => 2, 'is_active' => 1])
            ->assertRedirect();
        $this->assertSame(2, $customer->fresh()->group_id);

        $this->delete('/admin/customer-groups/1')->assertRedirect();
        $this->assertDatabaseHas('customer_groups', ['code' => 'general']);
    }
}

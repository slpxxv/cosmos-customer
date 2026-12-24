<?php

declare(strict_types=1);

namespace Cosmos\Customer\Tests;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Customer\Application\Service\RegisterCustomer;
use Cosmos\Customer\Application\Service\SaveCustomerGroup;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Cosmos\Framework\PageCache\VaryCookie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

final class PageCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_page_is_stored_once_and_holds_no_session_data(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('csrf-token');

        $hit = $this->get('/')->assertOk()->assertHeader('X-Cosmos-Cache', 'HIT')->assertSee('Sign in');
        $this->assertSame([], $hit->headers->getCookies());
    }

    public function test_settings_change_flushes_pages(): void
    {
        $this->get('/');
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Cosmos/blank']);
        $this->app->forgetScopedInstances();

        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('orbit.css', false);
    }

    public function test_each_segment_has_its_own_copy_without_personal_data(): void
    {
        $this->get('/');
        $customer = $this->customer('Zofia Nowak');

        // Signing in (any uncached page) is what gives the visitor the segment cookie.
        $cookie = $this->vary($this->actingAs($customer, 'customer')->get('/customer/account'));

        $miss = $this->withUnencryptedCookie(VaryCookie::NAME, $cookie)->get('/');
        $miss->assertHeader('X-Cosmos-Cache', 'MISS')->assertSee('My account')->assertDontSee('Zofia')->assertDontSee('Sign in');
        $this->assertStringContainsString('Zofia Nowak', (string) $miss->getCookie('cosmos_private', false)?->getValue());

        $this->withUnencryptedCookie(VaryCookie::NAME, $cookie)->get('/')->assertHeader('X-Cosmos-Cache', 'HIT')->assertSee('My account');
    }

    public function test_groups_are_separate_segments(): void
    {
        $group = $this->app->make(SaveCustomerGroup::class)->handle(null, 'wholesale', 'Wholesale');
        $retail = $this->vary($this->actingAs($this->customer('A', 'a@example.com'), 'customer')->get('/customer/account'));
        $customer = $this->customer('B', 'b@example.com');
        $customer->update(['group_id' => $group->id]);
        $this->app['auth']->forgetGuards();
        $wholesale = $this->vary($this->actingAs($customer->fresh(), 'customer')->get('/customer/account'));

        $vary = new VaryCookie((string) config('app.key'));
        $this->assertSame(['customer_group' => 'general', 'logged_in' => '1'], $vary->decode($retail));
        $this->assertSame(['customer_group' => 'wholesale', 'logged_in' => '1'], $vary->decode($wholesale));
    }

    public function test_forged_segment_cookie_is_ignored(): void
    {
        $this->get('/');
        $forged = (new VaryCookie('another-key'))->encode(['logged_in' => '1'], time() + 60);

        $this->withUnencryptedCookie(VaryCookie::NAME, $forged)->get('/')
            ->assertHeader('X-Cosmos-Cache', 'HIT')->assertSee('Sign in');
    }

    public function test_account_page_is_never_cached(): void
    {
        $this->actingAs($this->customer('A'), 'customer');

        $this->get('/customer/account')->assertOk()->assertHeaderMissing('X-Cosmos-Cache');
        $this->get('/customer/account')->assertHeaderMissing('X-Cosmos-Cache');
    }

    private function customer(string $name, string $email = 'z@example.com'): CustomerRecord
    {
        $customer = $this->app->make(RegisterCustomer::class)->handle($name, $email, 'password123');

        return CustomerRecord::findOrFail($customer->id);
    }

    private function vary(TestResponse $response): string
    {
        return (string) $response->getCookie(VaryCookie::NAME, false)?->getValue();
    }
}

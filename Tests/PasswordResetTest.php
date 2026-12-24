<?php

declare(strict_types=1);

namespace Cosmos\Customer\Tests;

use Cosmos\Customer\Application\Service\RegisterCustomer;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Cosmos\Email\Application\Service\EmailRenderer;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Mime\Email;

final class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_resets_the_password_with_the_mailed_link_once(): void
    {
        config(['app.url' => 'https://shop.test']);
        $this->app->make(RegisterCustomer::class)->handle('Ola', 'ola@example.com', 'password123');

        $this->get('/customer/password/forgot')->assertOk();
        // A forged Host header must not end up in the mailed link.
        $this->post('http://evil.test/customer/password/forgot', ['email' => 'OLA@example.com'])->assertRedirect();
        $this->assertCount(1, $this->sent());
        $link = $this->link();
        $this->assertStringStartsWith('https://shop.test/customer/password/reset/', $link);

        $token = basename((string) parse_url($link, PHP_URL_PATH));
        $data = ['token' => $token, 'email' => 'ola@example.com', 'password' => 'new-password1', 'password_confirmation' => 'new-password1'];
        $this->get(str_replace('https://shop.test', '', $link))->assertOk()->assertSee($token);
        $this->post('/customer/password/reset', $data)->assertRedirect('/customer/login');

        $this->assertTrue(Hash::check('new-password1', CustomerRecord::first()->password));
        $this->assertSame('Your password was changed', $this->sent()->last()->getSubject());
        $this->post('/customer/password/reset', $data)->assertSessionHasErrors('email');
    }

    public function test_unknown_and_inactive_accounts_get_the_same_answer_and_no_mail(): void
    {
        $this->app->make(RegisterCustomer::class)->handle('Ola', 'ola@example.com', 'password123');
        CustomerRecord::query()->update(['is_active' => false]);

        foreach (['ola@example.com', 'nobody@example.com'] as $email) {
            $this->post('/customer/password/forgot', ['email' => $email])->assertRedirect()->assertSessionHas('status');
        }
        $this->assertCount(0, $this->sent());
    }

    public function test_administrator_resets_the_password(): void
    {
        $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));

        $this->get('/admin/login')->assertOk()->assertSee('Forgot password?');
        $this->post('/admin/password/forgot', ['email' => 'root@example.com'])->assertRedirect('/admin/password/forgot');
        $link = $this->link();
        $this->get((string) parse_url($link, PHP_URL_PATH))->assertOk();
        $this->post('/admin/password/reset', [
            'token' => basename((string) parse_url($link, PHP_URL_PATH)), 'email' => 'root@example.com',
            'password' => 'new-password1', 'password_confirmation' => 'new-password1',
        ])->assertRedirect();

        $this->assertTrue(Hash::check('new-password1', AdminUserRecord::first()->password));
    }

    public function test_texts_edited_in_the_administration_are_escaped_and_checked(): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        $this->get('/admin/email-templates')->assertOk()->assertSee('Customer: reset password');
        $url = '/admin/email-templates/customer_reset_password';
        $this->put($url, ['subject' => 'Hi', 'body' => 'No link here'])->assertRedirect();
        $this->put($url, ['subject' => 'Hi', 'body' => '{{ reset_url }} {{ secret }}'])->assertRedirect();
        $this->assertDatabaseCount('email_templates', 0);

        $this->put($url, ['subject' => 'New key for {{ name }}', 'body' => "<b>{{ name }}</b> & co\n\nOpen {{ reset_url }}."])->assertRedirect();
        $this->get($url)->assertOk()->assertSee('New key for');

        $email = $this->app->make(EmailRenderer::class)->render('customer_reset_password', [
            'name' => '<script>x</script>', 'reset_url' => 'https://shop.test/r?a=1&email=a%40b.c', 'minutes' => 60,
        ]);
        $this->assertSame('New key for <script>x</script>', $email['subject']);
        $this->assertStringNotContainsString('<script>', $email['html']);
        $this->assertStringContainsString('&lt;b&gt;&lt;script&gt;x&lt;/script&gt;&lt;/b&gt; &amp; co', $email['html']);
        $this->assertStringContainsString('<a href="https://shop.test/r?a=1&amp;email=a%40b.c">', $email['html']);

        $this->post($url.'/test')->assertRedirect();
        $this->assertStringContainsString('[reset_url]', $this->sent()->last()->getTextBody());

        $this->delete($url)->assertRedirect();
        $this->assertDatabaseCount('email_templates', 0);
    }

    /** @return Collection<int, Email> */
    private function sent(): Collection
    {
        return $this->app['mail.manager']->mailer()->getSymfonyTransport()->messages()->map(fn ($m) => $m->getOriginalMessage());
    }

    private function link(): string
    {
        preg_match('#https?://\S+/password/reset/\S+#', (string) $this->sent()->last()->getTextBody(), $match);

        return $match[0] ?? $this->fail('No reset link in the e-mail.');
    }
}

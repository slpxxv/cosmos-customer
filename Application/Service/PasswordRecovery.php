<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Closure;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Cosmos\Customer\Infrastructure\Persistence\CustomerRecord;
use Cosmos\Email\Application\Service\EmailSender;
use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;

final readonly class PasswordRecovery
{
    public function __construct(
        private PasswordBrokerFactory $brokers,
        private CustomerRepository $customers,
        private EmailSender $emails,
        private ChangePassword $change,
        private EmailVerification $verification,
    ) {}

    /**
     * Mails a link when an active customer has this address. Says nothing either
     * way: callers must not reveal which addresses have accounts.
     *
     * @param  null|Closure(CustomerRecord, string): void  $deliver  sends the token in another way
     */
    public function sendLink(string $email, ?Closure $deliver = null): void
    {
        $this->brokers->broker('customers')->sendResetLink(
            ['email' => mb_strtolower(trim($email)), 'is_active' => true],
            $deliver ?? function ($customer, string $token): void {
                $this->emails->send('customer_reset_password', $customer->email, [
                    'name' => $customer->name,
                    // Never from the request: a forged Host header would send the token elsewhere.
                    'reset_url' => rtrim((string) config('app.url'), '/')
                        .route('customer.password.reset', ['token' => $token, 'email' => $customer->email], false),
                    'minutes' => (int) config('auth.passwords.customers.expire'),
                ]);
            },
        );
    }

    /** False when the link is wrong, used or expired. */
    public function reset(string $email, string $token, string $password): bool
    {
        $status = $this->brokers->broker('customers')->reset(
            ['email' => mb_strtolower(trim($email)), 'token' => $token, 'password' => $password, 'is_active' => true],
            function ($record, string $password): void {
                $this->change->handle($record->id, $password);
                $customer = $this->verification->markVerified($this->customers->find($record->id));
                $this->emails->send('password_changed', $customer->email(), ['name' => $customer->name()]);
            },
        );

        return $status === PasswordBroker::PASSWORD_RESET;
    }
}

<?php

declare(strict_types=1);

namespace Cosmos\Customer\Application\Service;

use Cosmos\Customer\Domain\Model\Customer;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use DateTimeImmutable;

final readonly class EmailVerification
{
    public const int HOURS = 48;

    public function __construct(private CustomerRepository $customers) {}

    /** The token stops working when the address or the password changes. */
    public function token(int $customerId): ?string
    {
        $customer = $this->customers->find($customerId);
        if ($customer === null || $customer->publicId() === null) {
            return null;
        }
        $expires = time() + self::HOURS * 3600;

        return implode('.', [$customer->publicId(), $expires, $this->sign($customer, $expires)]);
    }

    /** Null when the token is wrong or expired. Opening the same link twice is fine. */
    public function verify(string $token): ?Customer
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || ! ctype_digit($parts[1]) || (int) $parts[1] < time()) {
            return null;
        }
        [$publicId, $expires, $signature] = $parts;
        $customer = $this->customers->findByPublicId($publicId);
        if ($customer === null || ! hash_equals($this->sign($customer, (int) $expires), $signature)) {
            return null;
        }

        return $this->markVerified($customer);
    }

    public function markVerified(Customer $customer): Customer
    {
        if ($customer->isEmailVerified()) {
            return $customer;
        }
        $customer->verifyEmail(new DateTimeImmutable);

        return $this->customers->save($customer);
    }

    private function sign(Customer $customer, int $expires): string
    {
        $payload = ['customer-email', $customer->publicId(), $customer->email(), $expires, $this->customers->passwordHash((int) $customer->id)];

        return hash_hmac('sha256', (string) json_encode($payload), (string) config('app.key'));
    }
}

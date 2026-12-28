<?php

declare(strict_types=1);

namespace Cosmos\Customer\Domain\Model;

use Cosmos\Customer\Domain\Exception\InvalidCustomer;
use DateTimeImmutable;

final class Customer
{
    private ?string $publicId = null;

    private ?DateTimeImmutable $emailVerifiedAt = null;

    public function __construct(
        public readonly ?int $id,
        private string $name,
        private string $email,
        private int $groupId,
        private bool $active = true,
    ) {
        $this->rename($name);
        $this->changeEmail($email);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function groupId(): int
    {
        return $this->groupId;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    /** Null until the customer is stored. */
    public function publicId(): ?string
    {
        return $this->publicId;
    }

    public function emailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function isEmailVerified(): bool
    {
        return $this->emailVerifiedAt !== null;
    }

    public function verifyEmail(DateTimeImmutable $at): void
    {
        $this->emailVerifiedAt ??= $at;
    }

    public function rename(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidCustomer('Name is required.');
        }
        $this->name = $name;
    }

    public function changeEmail(string $email): void
    {
        $email = mb_strtolower(trim($email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidCustomer(sprintf('"%s" is not a valid email address.', $email));
        }
        $this->email = $email;
    }

    public function assignGroup(int $groupId): void
    {
        $this->groupId = $groupId;
    }

    public function activate(): void
    {
        $this->active = true;
    }

    public function deactivate(): void
    {
        $this->active = false;
    }

    /** @return array{id: ?int, name: string, email: string, group_id: int, is_active: bool, public_id: ?string, email_verified_at: ?DateTimeImmutable} */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'group_id' => $this->groupId,
            'is_active' => $this->active,
            'public_id' => $this->publicId,
            'email_verified_at' => $this->emailVerifiedAt,
        ];
    }

    /**
     * Rebuilds a stored customer without applying the rules again.
     *
     * @param  array{id: ?int, name: string, email: string, group_id: int, is_active: bool, public_id?: ?string, email_verified_at?: ?DateTimeImmutable}  $data
     */
    public static function fromSnapshot(array $data): self
    {
        $model = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $model->id = $data['id'];
        $model->name = $data['name'];
        $model->email = $data['email'];
        $model->groupId = $data['group_id'];
        $model->active = $data['is_active'];
        $model->publicId = $data['public_id'] ?? null;
        $model->emailVerifiedAt = $data['email_verified_at'] ?? null;

        return $model;
    }
}

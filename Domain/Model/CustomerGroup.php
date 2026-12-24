<?php

declare(strict_types=1);

namespace Cosmos\Customer\Domain\Model;

use Cosmos\Customer\Domain\Exception\InvalidCustomer;

/**
 * A customer segment. The code is what layouts and the page cache see.
 */
final class CustomerGroup
{
    /** Group of newly registered customers; cannot be deleted or recoded. */
    public const string DEFAULT_CODE = 'general';

    public function __construct(
        public readonly ?int $id,
        private string $code,
        private string $name,
    ) {
        $this->recode($code);
        $this->rename($name);
    }

    public function code(): string
    {
        return $this->code;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function isDefault(): bool
    {
        return $this->code === self::DEFAULT_CODE;
    }

    public function recode(string $code): void
    {
        if (preg_match('/^[a-z0-9_]{1,32}$/', $code) !== 1) {
            throw new InvalidCustomer('Group code: 1–32 lowercase letters, digits or underscores.');
        }
        $this->code = $code;
    }

    public function rename(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 64) {
            throw new InvalidCustomer('Group name must be 1–64 characters long.');
        }
        $this->name = $name;
    }

    /** @return array{id: ?int, code: string, name: string} */
    public function snapshot(): array
    {
        return ['id' => $this->id, 'code' => $this->code, 'name' => $this->name];
    }

    /** @param array{id: ?int, code: string, name: string} $data */
    public static function fromSnapshot(array $data): self
    {
        $model = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $model->id = $data['id'];
        $model->code = $data['code'];
        $model->name = $data['name'];

        return $model;
    }
}

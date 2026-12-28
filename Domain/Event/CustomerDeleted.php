<?php

declare(strict_types=1);

namespace Cosmos\Customer\Domain\Event;

final readonly class CustomerDeleted
{
    public function __construct(
        public int $id,
        public string $publicId,
    ) {}
}

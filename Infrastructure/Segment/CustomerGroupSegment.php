<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Segment;

use Cosmos\Customer\Infrastructure\Http\CurrentCustomer;
use Cosmos\Framework\Segment\SegmentProvider;
use Illuminate\Http\Request;

final readonly class CustomerGroupSegment implements SegmentProvider
{
    public function __construct(private CurrentCustomer $customer) {}

    public function code(): string
    {
        return 'customer_group';
    }

    public function value(Request $request): string
    {
        return (string) $this->customer->get($request)?->group?->code;
    }
}

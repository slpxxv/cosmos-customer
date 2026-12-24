<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Segment;

use Cosmos\Customer\Infrastructure\Http\CurrentCustomer;
use Cosmos\Framework\Segment\SegmentProvider;
use Illuminate\Http\Request;

final readonly class LoggedInSegment implements SegmentProvider
{
    public function __construct(private CurrentCustomer $customer) {}

    public function code(): string
    {
        return 'logged_in';
    }

    public function value(Request $request): string
    {
        return $this->customer->get($request) === null ? '' : '1';
    }
}

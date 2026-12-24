<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Segment;

use Cosmos\Customer\Infrastructure\Http\CurrentCustomer;
use Cosmos\Framework\PageCache\PrivateDataProvider;
use Illuminate\Http\Request;

final readonly class CustomerPrivateData implements PrivateDataProvider
{
    public function __construct(private CurrentCustomer $customer) {}

    public function data(Request $request): array
    {
        $customer = $this->customer->get($request);

        return $customer === null ? [] : ['customer.name' => $customer->name];
    }
}

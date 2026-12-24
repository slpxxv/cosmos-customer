<?php

use Cosmos\Customer\Domain\Repository\CustomerGroupRepository;
use Cosmos\Customer\Domain\Repository\CustomerRepository;
use Cosmos\Customer\Infrastructure\Persistence\EloquentCustomerGroupRepository;
use Cosmos\Customer\Infrastructure\Persistence\EloquentCustomerRepository;

return [
    'singletons' => [
        CustomerRepository::class => EloquentCustomerRepository::class,
        CustomerGroupRepository::class => EloquentCustomerGroupRepository::class,
    ],
];

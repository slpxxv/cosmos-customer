<?php

return [
    'Cosmos_Customer::customers' => ['title' => 'Customers', 'icon' => 'users', 'sort' => 50],
    'Cosmos_Customer::customers_all' => [
        'title' => 'All customers',
        'parent' => 'Cosmos_Customer::customers',
        'route' => 'admin.customers.index',
        'acl' => 'Cosmos_Customer::customers',
        'sort' => 10,
    ],
    'Cosmos_Customer::groups' => [
        'title' => 'Customer groups',
        'parent' => 'Cosmos_Customer::customers',
        'route' => 'admin.customer-groups.index',
        'acl' => 'Cosmos_Customer::customers',
        'sort' => 20,
    ],
];

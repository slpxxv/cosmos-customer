<?php

use Cosmos\Customer\UI\Http\Controllers\CustomerGroupsController;
use Cosmos\Customer\UI\Http\Controllers\CustomersController;
use Illuminate\Support\Facades\Route;

Route::middleware('acl:Cosmos_Customer::customers')->group(function () {
    Route::resource('customers', CustomersController::class)->only(['index', 'edit', 'update', 'destroy']);
    Route::resource('customer-groups', CustomerGroupsController::class)->except('show')->parameters(['customer-groups' => 'group']);
});

<?php

use Cosmos\Customer\Infrastructure\Http\RequireStorefront;
use Cosmos\Customer\UI\Http\Controllers\AccountController;
use Cosmos\Customer\UI\Http\Controllers\PasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireStorefront::class)->prefix('customer')->as('customer.')->controller(AccountController::class)->group(function () {
    Route::get('login', 'login')->name('login');
    Route::post('login', 'authenticate')->middleware('throttle:6,1');
    Route::get('register', 'register')->name('register');
    Route::post('register', 'store')->middleware('throttle:6,1');
    Route::get('account', 'account')->name('account');
    Route::post('logout', 'logout')->name('logout');
});

Route::middleware(RequireStorefront::class)->prefix('customer/password')->as('customer.password.')->controller(PasswordController::class)->group(function () {
    Route::get('forgot', 'request')->name('request');
    Route::post('forgot', 'email')->middleware('throttle:6,1')->name('email');
    Route::get('reset/{token}', 'edit')->name('reset');
    Route::post('reset', 'update')->middleware('throttle:6,1')->name('update');
});

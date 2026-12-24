<?php

declare(strict_types=1);

namespace Cosmos\Customer\Tests;

use Cosmos\Framework\Testing\TestCase as CosmosTestCase;
use Cosmos\Framework\View\Result\Page;
use Illuminate\Support\Facades\Route;

abstract class TestCase extends CosmosTestCase
{
    /** A cacheable storefront page: an application brings its own. */
    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/', fn () => Page::make('test_home')->cacheable())->name('home');
    }
}

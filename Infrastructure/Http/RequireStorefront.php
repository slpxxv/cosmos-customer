<?php

declare(strict_types=1);

namespace Cosmos\Customer\Infrastructure\Http;

use Closure;
use Cosmos\Framework\Config\ScopeConfig;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hides the built-in sign-in pages in applications that bring their own. */
final readonly class RequireStorefront
{
    public function __construct(private ScopeConfig $config) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->config->isSetFlag('customer/storefront/enabled'), 404);

        return $next($request);
    }
}

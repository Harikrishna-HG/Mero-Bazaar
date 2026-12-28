<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every search and filter in the store is a single value. A hand-made URL such as ?q[]=x would
 * otherwise reach code that expects text and cause a server error.
 */
class DropArrayQueryParameters
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->query->replace(array_filter($request->query->all(), fn (mixed $value): bool => ! is_array($value)));

        return $next($request);
    }
}

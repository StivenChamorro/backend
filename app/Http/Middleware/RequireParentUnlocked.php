<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireParentUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->user()?->hasRole('admin')
                || (bool) $request->session()->get('parent_unlocked', false),
            423,
            'Unlock the parent area first.'
        );

        return $next($request);
    }
}

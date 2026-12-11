<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ChangedPassword
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}

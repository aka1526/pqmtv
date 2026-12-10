<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Simple password gate for the admin pages (password comes from ADMIN_PASSWORD in .env). */
class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.admin_password') !== '' && ! $request->session()->get('admin_ok')) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}

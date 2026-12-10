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
        if (! static::check($request)) {
            return redirect()->route('login');
        }

        return $next($request);
    }

    /** True when the request comes from a logged-in admin (or no admin password is set). */
    public static function check(Request $request): bool
    {
        return config('app.admin_password') === '' || (bool) $request->session()->get('admin_ok');
    }
}

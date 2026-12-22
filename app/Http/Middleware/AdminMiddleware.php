<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isStaff()) {
            return redirect()->route('admin.login')->with('error', 'Silakan login menggunakan akun staf MDN Printing.');
        }
        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{

protected function redirectTo($request)
{
    return $request->expectsJson() ? null : route('login');
}

public function handle($request, Closure $next, ...$guards)
{
    if (Auth::check()) {
        // Only regenerate if session exists
        if (Auth::viaRemember() && $request->session()) {
            $request->session()->regenerate();
        }
        return $next($request);
    }

    return redirect()->route('login')->with('message', 'تکایە دوبارە چوونەژوورەوە ئەنجام بدە.');
}

}

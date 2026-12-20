<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\Response;

class CheckStudentLoginEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only check for students, not staff
        if (Auth::check() && Auth::user()->hasRole('Student')) {
            $studentLogin = Setting::first()->student_login ?? 1;
            
            // If student login is disabled, logout the student
            if (!$studentLogin) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                
                return redirect()->route('login')->with([
                    'error' => 'چوونەژوورەوەی خوێندکاران لەلایەن کارگێڕیەوە ناچالاککراوە.',
                ]);
            }
        }

        return $next($request);
    }
}

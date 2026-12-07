<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckTeacherLoginEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Check if user is a Teacher and not an Admin or SuperAdmin
            if ($user->hasRole('Teacher') && !$user->hasAnyRole(['Admin', 'SuperAdmin'])) {
                $teacher = $user->teacher;

                // If teacher login is disabled, immediately logout the teacher
                if ($teacher && !$teacher->can_login) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    return redirect()->route('login')->with([
                        'error' => 'چوونەژوورەوەی ئەم مامۆستایە لەلایەن کارگێڕییەوە ڕاگیراوە.',
                    ]);
                }
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Http\Controllers\StudentBadgeController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentBadgeInfoCompleted
{
    /**
     * Redirect students missing blood_group or badge_photo to the required setup form.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
        if (!$user->hasRole('Student')) {
            return $next($request);
        }

        $student = $user->student()->withoutGlobalScopes()->first();
        if (!$student) {
            return $next($request);
        }

        $hasBloodGroup = filled(trim((string) $student->blood_group));
        $hasPhoto = filled(trim((string) $student->badge_photo));

        if ($hasBloodGroup && $hasPhoto) {
            return $next($request);
        }

        if (!StudentBadgeController::isStageRequiredForBadge((int) $student->class_id)) {
            return $next($request);
        }

        // Allow badge setup routes and logout so student can complete setup or sign out
        if (
            $request->routeIs('student.badge-setup.show') ||
            $request->routeIs('student.badge-setup.store') ||
            $request->routeIs('student-badges.photo.show') ||
            $request->routeIs('logout') ||
            $request->is('student/badge/setup') ||
            $request->is('logout')
        ) {
            return $next($request);
        }

        return redirect()->route('student.badge-setup.show');
    }
}

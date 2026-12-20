<?php

namespace App\Http\Middleware;

use App\Models\Department;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        // Get selected department from session, defaulting to 1 (Computer) if not set
        if (!$request->session()->exists('selected_department_id')) {
            $request->session()->put('selected_department_id', 1);
        }
        $selectedDepartmentId = $request->session()->get('selected_department_id');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => function () {
                if ($user = Auth::user()) {
                    if ($user->hasRole('Student')) {
                        return [
                            'user' => [
                                'student_class_id' => $user->student->class_id,
                                'id' => $user->id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'role' => $user->getRoleNames()->first(),
                            ],
                        ];
                    } else {
                        return [
                            'user' => [

                                'id' => $user->id,
                                'name' => $user->name,
                                'email' => $user->email,
                                'role' => $user->getRoleNames()->first(),
                            ],
                        ];
                    }
                }
                return ['user' => null];
            },
            'ziggy' => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'errors' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),

            ],
            'allow_student_show_marks' => Setting::first()?->allow_student_show_marks ?? 0,
            'allow_show_result' => Student::where('user_id', Auth::id())
                ->with('class')
                ->first()?->allow_show_result ?? 0,
            'allow_student_show_results' => Setting::first()?->allow_student_show_results ?? 0,
            'future_stage_enabled' => Setting::first()?->future_stage_enabled ?? 1,
            'student' => Student::where('user_id', Auth::id())
                ->with('class')
                ->first(),
            // Department filter data
            'nav_departments' => (function() use ($request) {
                $query = Department::where('is_active', true)->orderBy('name');
                if (Auth::check() && !Auth::user()->hasRole('SuperAdmin')) {
                    if (Auth::user()->hasRole('Accountant')) {
                        $userId = Auth::id();
                        $query->whereHas('users', function ($q) use ($userId) {
                            $q->where('users.id', $userId);
                        });
                    } elseif (Auth::user()->hasRole('Teacher')) {
                        $userId = Auth::id();
                        $query->whereHas('subjects', function ($q) use ($userId) {
                            $q->whereHas('teacher', function ($q2) use ($userId) {
                                $q2->where('user_id', $userId);
                            });
                        });
                    }
                }
                return $query->get(['id', 'name', 'slug']);
            })(),
            'selected_department_id' => (function() use ($request, $selectedDepartmentId) {
                $query = Department::where('is_active', true)->orderBy('name');
                if (Auth::check() && !Auth::user()->hasRole('SuperAdmin')) {
                    if (Auth::user()->hasRole('Accountant')) {
                        $userId = Auth::id();
                        $query->whereHas('users', function ($q) use ($userId) {
                            $q->where('users.id', $userId);
                        });
                    } elseif (Auth::user()->hasRole('Teacher')) {
                        $userId = Auth::id();
                        $query->whereHas('subjects', function ($q) use ($userId) {
                            $q->whereHas('teacher', function ($q2) use ($userId) {
                                $q2->where('user_id', $userId);
                            });
                        });
                    }
                }
                $allowedIds = $query->pluck('id')->toArray();
                if (!in_array($selectedDepartmentId, $allowedIds) && count($allowedIds) > 0) {
                    $selectedDepartmentId = $allowedIds[0];
                    $request->session()->put('selected_department_id', $selectedDepartmentId);
                }
                return $selectedDepartmentId;
            })(),
        ];
    }
}

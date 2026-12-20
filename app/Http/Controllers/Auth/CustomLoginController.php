<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Student;
use Illuminate\Foundation\Auth\ThrottlesLogins;


use Inertia\Inertia;

class CustomLoginController extends Controller
{
  

    /**
     * Return the login identifier field
     */
    public function username()
    {
        return 'login'; // input name in your login form
    }

    /**
     * Show login page (Inertia)
     */
    public function showLoginForm()
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
                    
          'login.required' => 'پێویستە سڕیاڵ یان ئیمەیڵ بنووسرێت.',
            'login.string'   => 'ناوی بەکارهێنەر دەبێت بە شێوەی دەق بێت.',
            
            'password.required' => 'تکایە تێپەڕەوشە بنووسە.',
            'password.string'   => 'تێپەڕەوشە دەبێت بە شێوەی دەق بێت.',
        ]);
        $login = $request->input('login');
        $password = $request->input('password');
        $remember = $request->has('remember');

        // Staff login by email
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $login)->first();
            if ($user && $user->hasAnyRole(['Teacher','Admin','Accountant','Administration','SuperAdmin','Library']) && Hash::check($password, $user->password)) {
                if ($user->hasRole('Teacher') && !$user->hasAnyRole(['Admin', 'SuperAdmin'])) {
                    $teacher = $user->teacher;
                    if ($teacher && !$teacher->can_login) {
                        return redirect()->back()->with([
                            'error' => 'چوونەژوورەوەی ئەم مامۆستایە لەلایەن کارگێڕییەوە ڕاگیراوە.',
                        ]);
                    }
                }
                Auth::login($user, $remember);
                $request->session()->regenerate();
                return redirect()->intended('/home');
            }
        } 
        else {
            $studentLogin = Setting::first()->student_login;
            if (!$studentLogin) {
                return redirect()->back()->with([
                    'error' => 'چوونەژوورەوەی خوێندکاران لەلایەن کارگێڕیەوە ناچالاککراوە.',
                ]);
            }
            $student = Student::withoutGlobalScopes()->with('user')->where('serial_number', $login)->first();
            if ($student && $student->user && $student->user->hasRole('Student') && Hash::check($password, $student->user->password)) {
                Auth::login($student->user, $remember);
                $request->session()->regenerate();
                $request->session()->put('selected_department_id', $student->department_id);
                return redirect()->intended('/home');
            }
            
        }
        return redirect()->back()->with([
            'error' => 'هەژمار یان وشەی نهێنی هەڵەیە.',
        ]);
    }

    /**
     * Handle logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}





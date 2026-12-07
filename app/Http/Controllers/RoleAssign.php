<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class RoleAssign extends Controller
{

    public function index(Request $request)
    {
        $query = User::with(['roles', 'student']); 

        // Filter by search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%");
            });
        }

        // Filter by role
        if ($request->filled('role')) {
            $role = $request->role;
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        // Paginate
        $users = $query->latest()->paginate(20)->withQueryString();
        $roles = Role::all();

        return Inertia::render('User/Index', [
            'users' => $users,
            'roles' => $roles,
            'filters' => $request->only(['search', 'role']),
            'pagination' => $users->links()->toHtml()
        ]);
    }






    public function create()
    {
        $roles = Role::latest()->get();
        $departments = \App\Models\Department::orderBy('name')->get();

        return Inertia::render('User/Create', compact('roles', 'departments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'email'     => 'nullable|email|max:255|unique:users',
            'password'  => 'required|string|min:8',
            'selected_departments' => 'nullable|array',
            'selected_departments.*' => 'exists:departments,id',
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password)
        ]);

        $user->assignRole($request->role);

        if ($request->has('selected_departments')) {
            $user->departments()->sync($request->selected_departments);
        }

        return redirect()->route('assignrole.index')->with('success', 'بەکارهێنەر بە سەرکەوتوویی زیادکرا.');
    }

    public function edit($id)
    {
        $user = User::with(['roles', 'departments'])->findOrFail($id);
        $roles = Role::latest()->get();
        $departments = \App\Models\Department::orderBy('name')->get();

        return Inertia::render('User/Edit', compact('user', 'roles', 'departments'));
    }

public function update(Request $request, $id)
{
    $request->validate([
        'name'  => 'required|string|max:255',
        'email' => 'nullable|email|max:255|unique:users,email,' . $id,
        'password' => 'nullable|min:6',
        'selectedroles' => 'required|array',
        'selectedroles.*' => 'exists:roles,name',
        'selected_departments' => 'nullable|array',
        'selected_departments.*' => 'exists:departments,id',
    ], [
        'name.required' => 'ناو پێویستە.',
        'email.required' => 'ئیمەیڵ پێویستە.',
        'email.email' => 'نیشانی ئیمەیڵ دروست بنووسە.',
        'email.unique' => 'ئیمەیڵ پێشتر بەکارهاتووە.',
        'password.min' => 'تێپەڕەوشە دەبێت لە :min پیت زیاتر بێت.',
        'selectedroles.required' => 'ڕۆڵ پێویستە.',
        'selectedroles.*.exists' => 'ڕۆڵ هەبوو نیە.',
    ]);

    $user = User::findOrFail($id);

    $auth = $request->user();
    if ($auth->hasRole('Admin') && !$auth->hasRole('SuperAdmin') && $user->hasRole('SuperAdmin')) {
        return back()->with('error', 'ئەدمین ناتوانێت ڕۆڵی سوپەر ئەدمین دەستکاری بکات.');

    }

    $user->update([
        'name'  => $request->name,
        'email' => $request->email,
        'password' => $request->password ? bcrypt($request->password) : $user->password,
    ]);

    // Optional extra protection: Admin cannot assign SuperAdmin role
    if ($auth->hasRole('Admin') && !$auth->hasRole('SuperAdmin')) {
        if (in_array('SuperAdmin', $request->selectedroles, true)) {
            return back()->with('error', 'ئەدمین ناتوانێت ڕۆڵی سوپەر ئەدمین دەستکاری بکات.');
        }
    }

    $user->syncRoles($request->selectedroles);

    if ($request->has('selected_departments')) {
        $user->departments()->sync($request->selected_departments);
    }

    return redirect()->route('assignrole.index')
        ->with('success', 'بەکارهێنەر بە سەرکەوتوویی نوێکرایەوە.');
}

   
public function destroy($id)
{
    $authUser = auth()->user(); // current logged-in user
    $user = User::findOrFail($id);

    // Rule 1: SuperAdmin can NOT be deleted (by anyone)
    if ($user->hasRole('SuperAdmin')) {
        return redirect()->back()->with('error', 'سۆپەر ئەدمین ناکرێت بسڕدرێتەوە.');
    }

    // Rule 2: Only SuperAdmin can delete Admin
    if ($user->hasRole('Admin') && !$authUser->hasRole('SuperAdmin')) {
        return redirect()->back()->with('error', 'تەنها سۆپەر ئەدمین دەتوانێت ئەدمین بسڕێتەوە.');
    }

    // (Optional safety) prevent deleting yourself
    if ($authUser->id === $user->id) {
        return redirect()->back()->with('error', 'ناتوانیت خۆت بسڕیتەوە.');
    }

    if ($user->hasRole('Teacher')) {
        $teacher = Teacher::where('user_id', $user->id)->first();

        if ($teacher && $teacher->subjects()->exists()) {
            return redirect()->back()->with('error', 'ناکرێت مامۆستا بسڕدرێتەوە چونکە بابەتی هەیە.');
        }

        $teacher?->delete();
    }

    if ($user->hasRole('Student')) {
        $student = Student::where('user_id', $user->id)->first();

        if ($student && (
            $student->attendances()->exists() ||
            $student->fees()->exists()
        )) {
            return redirect()->back()->with('error', 'ناکرێت خوێندکار بسڕدرێتەوە چونکە تۆمارەکانی هەیە.');
        }

        $student?->delete();
    }

    // Remove roles
    $user->syncRoles([]); // Spatie supports syncing/removing roles like this [web:78]

    // Remove profile picture if not default
    if ($user->profile_picture !== 'avatar.png') {
        $imagePath = public_path("images/profile/{$user->profile_picture}");
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    $user->delete();

    return redirect()->route('assignrole.index')->with('success', 'بەکارهێنەر بە سەرکەوتوویی سڕایەوە.');
}

}

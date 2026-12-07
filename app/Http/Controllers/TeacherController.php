<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Subject;
use App\Models\User;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TeacherController extends Controller
{
    public function index()
    {
        $teachers = Teacher::with(['user', 'subjects'])->latest()->paginate(10);

        return Inertia::render('Teacher/Index', [
            'teachers' => $teachers,
            'pagination' => $teachers->links()->toHtml(),
        ]);
    }

    public function manage(Request $request)
    {
        $query = Teacher::with(['user', 'subjects']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('can_login') && $request->can_login !== 'all') {
            $query->where('can_login', (int) $request->can_login);
        }

        $totalTeachers = Teacher::count();
        $allowedTeachers = Teacher::where('can_login', 1)->count();
        $blockedTeachers = Teacher::where('can_login', 0)->count();

        $teachers = $query->latest()->paginate(15)->withQueryString();

        return Inertia::render('Teacher/Manage', [
            'teachers' => $teachers,
            'filters' => $request->only(['search', 'can_login']),
            'stats' => [
                'total' => $totalTeachers,
                'allowed' => $allowedTeachers,
                'blocked' => $blockedTeachers,
            ],
            'pagination' => $teachers->links()->toHtml(),
        ]);
    }

    public function toggleLogin(Request $request, Teacher $teacher)
    {
        $newStatus = $request->has('can_login')
            ? (bool) $request->can_login
            : !$teacher->can_login;

        $teacher->update([
            'can_login' => $newStatus,
        ]);

        $statusText = $newStatus ? 'چالاککرا (ڕێگەی پێدرا)' : 'ناچالاککرا (ڕاگیرا)';

        return back()->with('success', "دۆخی چوونەژوورەوەی مامۆستا بە سەرکەوتوویی {$statusText}.");
    }

    public function bulkToggleLogin(Request $request)
    {
        $request->validate([
            'status' => 'required|boolean',
            'teacher_ids' => 'nullable|array',
            'teacher_ids.*' => 'integer|exists:teachers,id',
        ]);

        $status = (bool) $request->status;

        $query = Teacher::query();
        if ($request->filled('teacher_ids') && count($request->teacher_ids) > 0) {
            $query->whereIn('id', $request->teacher_ids);
        }

        $query->update(['can_login' => $status]);

        $statusText = $status ? 'چالاککران (ڕێگەیان پێدرا)' : 'ناچالاککران (ڕاگیران)';

        return back()->with('success', "دۆخی چوونەژوورەوەی مامۆستایان بە سەرکەوتوویی {$statusText}.");
    }

    public function create()
    {
        return Inertia::render('Teacher/Create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'gender' => 'required|string',
            'can_login' => 'nullable|boolean',
        ], [
            'name.required' => 'ناو داواکراوە',
            'name.string' => 'ناو دەبێت دەق بێت',
            'name.max' => 'ناو نابێت لە ٢٥٥ پیت زیاتر بێت',

            'email.required' => 'ئیمەیڵ داواکراوە',
            'email.string' => 'ئیمەیڵ دەبێت دەق بێت',
            'email.email' => 'تکایە ئیمەیڵێکی دروست بنووسە',
            'email.max' => 'ئیمەیڵ نابێت لە ٢٥٥ پیت زیاتر بێت',
            'email.unique' => 'ئەم ئیمەیڵە پێشتر بەکارهێنراوە',

            'password.required' => 'وشەی نهێنی داواکراوە',
            'password.string' => 'وشەی نهێنی دەبێت دەق بێت',
            'password.min' => 'وشەی نهێنی دەبێت لانیکەم ٨ پیت بێت',

            'gender.required' => 'ڕەگەز داواکراوە',
            'gender.string' => 'ڕەگەز دەبێت دەق بێت',
        ]);

        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password)
        ]);

        $user->teacher()->create([
            'gender' => $request->gender,
            'can_login' => $request->has('can_login') ? (bool) $request->can_login : true,
        ]);

        $user->assignRole('Teacher');

        return redirect()->route('teacher.index');
    }

    public function show(Teacher $teacher)
    {
        
    }

    public function edit(Teacher $teacher)
    {
        $teacher->load('user');
        return Inertia::render('Teacher/Edit', compact('teacher'));
    }

    public function update(Request $request, Teacher $teacher)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$teacher->user_id,
            'gender' => 'required|string',
            'can_login' => 'nullable|boolean',
        ], [
            'name.required' => 'ناو داواکراوە',
            'name.string' => 'ناو دەبێت دەق بێت',
            'name.max' => 'ناو نابێت لە ٢٥٥ پیت زیاتر بێت',

            'email.required' => 'ئیمەیڵ داواکراوە',
            'email.string' => 'ئیمەیڵ دەبێت دەق بێت',
            'email.email' => 'تکایە ئیمەیڵێکی دروست بنووسە',
            'email.max' => 'ئیمەیڵ نابێت لە ٢٥٥ پیت زیاتر بێت',
            'email.unique' => 'ئەم ئیمەیڵە پێشتر بەکارهێنراوە',

            'gender.required' => 'ڕەگەز داواکراوە',
            'gender.string' => 'ڕەگەز دەبێت دەق بێت'
        ]);

        $user = User::findOrFail($teacher->user_id);

        if ($request->hasFile('profile_picture')) {
            $profile = Str::slug($user->name).'-'.$user->id.'.'.$request->profile_picture->getClientOriginalExtension();
            $request->profile_picture->move(public_path('images/profile'), $profile);
        } else {
            $profile = $user->profile_picture;
        }

        $user->update([
            'name'              => $request->name,
            'email'             => $request->email,
            'profile_picture'   => $profile
        ]);

        $teacherData = ['gender' => $request->gender];
        if ($request->has('can_login')) {
            $teacherData['can_login'] = (bool) $request->can_login;
        }

        $user->teacher()->update($teacherData);

        return redirect()->route('teacher.index');
    }

    public function destroy(Teacher $teacher)
    {
        // Check if teacher has related subjects
        if ($teacher->subjects()->exists()) {
            return back()->with('error', 'ناتوانرێت مامۆستا بسڕدرێتەوە چونکە بابەتی هەیە.');
        }

        // Check if teacher has attendance records
        if (Attendance::withoutGlobalScopes()->where('teacher_id', $teacher->id)->exists()) {
            return back()->with('error', 'ناتوانرێت مامۆستا بسڕدرێتەوە چونکە تۆماری نەهاتووەکانی هەیە.');
        }

        // Delete the teacher
        $user = $teacher->user;
        $teacher->delete();

        if ($user) {
            $user->removeRole('Teacher');
            $user->delete();
        }

        return redirect()->route('teacher.index')->with('success', 'مامۆستاکە بە سەرکەوتوویی سڕایەوە!');
    }
}

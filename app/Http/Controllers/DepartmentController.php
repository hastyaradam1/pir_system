<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class DepartmentController extends Controller
{
    /**
     * Display a listing of the departments.
     */
    public function index()
    {
        $departments = Department::orderBy('id')->paginate(20)->withQueryString();

        return Inertia::render('Department/Index', [
            'departments' => $departments,
            'pagination' => $departments->links()->toHtml(),
        ]);
    }

    /**
     * Show the form for creating a new department.
     */
    public function create()
    {
        return Inertia::render('Department/Create');
    }

    /**
     * Store a newly created department in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:departments,name',
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'تکایە ناوی بەش بنووسە',
            'name.unique' => 'ئەم ناوە پێشتر بەکارهاتووە',
            'name.max' => 'ناوی بەش زۆر درێژە',
            'description.max' => 'وەسف زۆر درێژە',
        ]);

        Department::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description ?? '',
            'is_active' => true,
        ]);

        return redirect()->route('department.index')
            ->with('success', 'بەشەکە بە سەرکەوتووی زیادکرا!');
    }

    /**
     * Show the form for editing the specified department.
     */
    public function edit(Department $department)
    {
        return Inertia::render('Department/Edit', [
            'department' => $department,
        ]);
    }

    /**
     * Update the specified department in storage.
     */
    public function update(Request $request, Department $department)
    {
        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:departments,name,' . $department->id,
            ],
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
        ], [
            'name.required' => 'تکایە ناوی بەش بنووسە',
            'name.unique' => 'ئەم ناوە پێشتر بەکارهاتووە',
            'name.max' => 'ناوی بەش زۆر درێژە',
            'description.max' => 'وەسف زۆر درێژە',
        ]);

        $department->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description ?? '',
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('department.index')
            ->with('success', 'بەشەکە بە سەرکەوتووی نوێکرایەوە!');
    }

    /**
     * Remove the specified department from storage.
     */
    public function destroy(Department $department)
    {
        // Check if department has related records
        if ($department->teachers()->exists() ||
            $department->students()->exists() ||
            $department->subjects()->exists() ||
            $department->grades()->exists()) {
            return back()->with('error', 'ناتوانرێت بەش بسڕدرێتەوە چونکە تۆماری پەیوەندیداری هەیە.');
        }

        $department->delete();

        return back()->with('success', 'بەشەکە بە سەرکەوتوویی سڕایەوە!');
    }
}

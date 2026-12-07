<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GradeController extends Controller
{



public function studentsSort(Request $request, $id)
{
    $class = Grade::findOrFail($id);
    
    // Get distinct groups
    $groups = Student::where('class_id', $id)
        ->select('group')
        ->distinct()
        ->whereNotNull('group')
        ->orderBy('group', 'asc')
        ->pluck('group');
    
    // Build the query for students
    $query = $class->students()
        ->orderBy('sort_name', 'asc');
    
    // ✅ FIX: Use null coalescing operator and always filter
    $selectedGroup = $request->input('group', 'A'); // Default to 'A' if not provided
    $query->where('group', $selectedGroup);
    
    $students = $query->get(['id', 'name', 'sort_name', 'group']);
    
    return Inertia::render('Classes/Sort_Student', [
        'classData' => $class,
        'students' => $students,
        'groups' => $groups,
        'filters' => [
            'group' => $selectedGroup // Pass the actual selected group
        ]
    ]);
}

public function updateStudentSort(Request $request, $id)
{
    $validated = $request->validate([
        'students' => 'required|array',
        'students.*.id' => 'required|exists:students,id',
    ]);

    foreach ($validated['students'] as $index => $student) {
        Student::where('id', $student['id'])->update([
            'sort_name' => $index + 1
        ]);
    }

    // ✅ FIX: Preserve the group parameter when redirecting
    return redirect()->route('classes.students.sort', [
        'id' => $id,
        'group' => $request->input('group', 'A')
    ])->with('success', 'ڕیزبەندی بە سەرکەوتوویی نوێکرایەوە');
}



public function index()
{
    $classes = Grade::with('subjects') // load subjects
        ->withCount('students')
        ->forDepartment()
        ->paginate(10);

    return Inertia::render('Classes/Index', [
        'classes' => $classes,
        'pagination' => $classes->links()->toHtml(),
    ]);
}



    public function create()
    {
        return Inertia::render('Classes/Create');
    }


    public function store(Request $request)
    {
        $request->validate([
            'class_name'        => 'required|string|max:255|unique:grades',
            'class_numeric'     => 'required|numeric',
            'class_description' => 'required|string|max:255'
        ]);

        Grade::create([
            'department_id'     => session('selected_department_id'),
            'class_name'        => $request->class_name,
            'class_numeric'     => $request->class_numeric,
            'class_description' => $request->class_description
        ]);

        return redirect()->route('classes.index');
    }


    public function show(Grade $grade)
    {
        //
    }

 
    public function edit($id)
    {
        $classs = Grade::findOrFail($id);

        return Inertia::render('Classes/Edit', compact('classs'));
    }


    public function update(Request $request, $id)
    {
        $request->validate([
            'class_name'        => 'required|string|max:255|unique:grades,class_name,'.$id,
            'class_numeric'     => 'required|numeric',
            'class_description' => 'required|string|max:255'
        ]);

        $class = Grade::findOrFail($id);

        $class->update([
            'department_id'     => session('selected_department_id'),
            'class_name'        => $request->class_name,
            'class_numeric'     => $request->class_numeric,
            'class_description' => $request->class_description
        ]);

        return redirect()->route('classes.index');
    }



    // public function destroy($id)
    // {
    //     $grade = Grade::findOrFail($id); // Fetch once and reuse
    //     $grade->subjects()->detach(); // Detach related subjects
    //     $grade->delete(); // Delete the grade

    //     return back()->with('success', 'پۆلەکە بە سەرکەوتوویی سڕایەوە.');
    // }




    

    public function assignSubject($classid)
    {
        $subjects = Subject::all()->groupBy('subject_code');
        $assigned   = Grade::with(['subjects','students.class'])->findOrFail($classid);

      return Inertia::render('Classes/Assign_subject', [
            'classid' => (int) $classid,
            'subjects' => $subjects,
            'assigned' => $assigned
        ]);

    }


    public function storeAssignedSubject(Request $request, $id)
    {
        $class = Grade::findOrFail($id);
        if ($id===10){
            return redirect()->route('classes.index')->with('error', 'ناتوانرێت بابەتەکان بۆ ئەم قۆناغی دەرچووی پەیمانگا دیاری بکرێن');
        }

        $class->subjects()->sync($request->selectedsubjects);

        return redirect()->route('classes.index');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Student;
use App\Models\Grade;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudentStatusController extends Controller
{
    /**
     * Display the student status management page with filters
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Build query with relationships
        $query = Student::with(['class', 'user'])->forDepartment();

        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('email', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        if ($request->filled('group')) {
            $query->where('group', $request->group);
        }

        // Filter by status
        if ($request->filled('allow_show_result') && $request->allow_show_result !== '') {
            $query->where('allow_show_result', $request->allow_show_result);
        }

        if ($request->filled('library_status') && $request->library_status !== '') {
            $query->where('library_status', $request->library_status);
        }

        if ($request->filled('accounting_status') && $request->accounting_status !== '') {
            $query->where('accounting_status', $request->accounting_status);
        }

        // Get paginated results
        $students = $query->orderBy('class_id')
                          ->orderBy('group')
                          ->orderBy('sort_name', 'asc')
                          ->paginate(40)
                          ->withQueryString();

        // Get all grades for filter dropdown
        $grades = Grade::orderBy('class_numeric')->forDepartment()->where('id', '!=', 10)->get();

        // Determine user permissions based on role
        $permissions = [
            'canToggleResult' => $user->hasRole(['SuperAdmin', 'Admin']),
            'canToggleLibrary' => $user->hasRole(['SuperAdmin', 'Admin', 'Library']),
            'canToggleAccounting' => $user->hasRole(['SuperAdmin', 'Admin', 'Accountant']),
            'canBulkUpdate' => $user->hasRole(['SuperAdmin', 'Admin']),
        ];

        return Inertia::render('StudentStatus/Index', [
            'students' => $students,
            'grades' => $grades,
            'filters' => $request->only(['search', 'class_id', 'group', 'allow_show_result', 'library_status', 'accounting_status']),
            'permissions' => $permissions,
            'userRole' => $user->getRoleNames()->first()
        ]);
    }

    /**
     * Toggle status for SuperAdmin and Admin (all fields)
     */
    public function toggleStatus(Request $request, $studentId)
    {
        $user = Auth::user();
        
        // Only SuperAdmin and Admin can access this route
        if (!$user->hasRole(['SuperAdmin', 'Admin'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە');
        }

        $validated = $request->validate([
            'field' => 'required|in:allow_show_result,library_status,accounting_status',
            'value' => 'required|boolean'
        ]);

        // Check specific permissions for each field
        if ($validated['field'] === 'allow_show_result' && !$user->hasRole(['SuperAdmin', 'Admin'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە بۆ گۆڕینی دۆخی فیدباک');
        }

        if ($validated['field'] === 'library_status' && !$user->hasRole(['SuperAdmin', 'Admin'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە بۆ گۆڕینی دۆخی کتێبخانە');
        }

        if ($validated['field'] === 'accounting_status' && !$user->hasRole(['SuperAdmin', 'Admin'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە بۆ گۆڕینی دۆخی ژمێریاری');
        }

        $student = Student::findOrFail($studentId);
        $student->update([
            $validated['field'] => $validated['value']
        ]);

        return back()->with('success', 'دۆخ بە سەرکەوتوویی نوێکرایەوە');
    }

    /**
     * Toggle library status only - for Library staff
     */
    public function toggleLibraryOnly(Request $request, $studentId)
    {
        $user = Auth::user();
        
        if (!$user->hasRole(['SuperAdmin', 'Admin', 'Library'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە');
        }

        $validated = $request->validate([
            'value' => 'required|boolean'
        ]);

        $student = Student::findOrFail($studentId);
        $student->update([
            'library_status' => $validated['value']
        ]);

        return back()->with('success', 'دۆخی کتێبخانە بە سەرکەوتوویی نوێکرایەوە');
    }

    /**
     * Toggle accounting status only - for Accounting staff
     */
    public function toggleAccountingOnly(Request $request, $studentId)
    {
        $user = Auth::user();
        
        if (!$user->hasRole(['SuperAdmin', 'Admin', 'Accountant'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە');
        }

        $validated = $request->validate([
            'value' => 'required|boolean'
        ]);

        $student = Student::findOrFail($studentId);
        $student->update([
            'accounting_status' => $validated['value']
        ]);

        return back()->with('success', 'دۆخی ژمێریاری بە سەرکەوتوویی نوێکرایەوە');
    }

    /**
     * Toggle all students matching current filters - for respective roles
     */
    public function toggleAll(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'field' => 'required|in:allow_show_result,library_status,accounting_status',
            'value' => 'required|boolean',
            'filters' => 'nullable|array'
        ]);

        // Check permissions for each field
        if ($validated['field'] === 'allow_show_result' && !$user->hasRole(['SuperAdmin', 'Admin'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە بۆ گۆڕینی دۆخی فیدباک');
        }

        if ($validated['field'] === 'library_status' && !$user->hasRole(['SuperAdmin', 'Admin', 'Library'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە بۆ گۆڕینی دۆخی کتێبخانە');
        }

        if ($validated['field'] === 'accounting_status' && !$user->hasRole(['SuperAdmin', 'Admin', 'Accountant'])) {
            return back()->with('error', 'ڕێگەت پێنەدراوە بۆ گۆڕینی دۆخی ژمێریاری');
        }

        $query = Student::query()->forDepartment();

        // Apply same filters as index
        if (!empty($validated['filters']['search'])) {
            $search = $validated['filters']['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($q2) use ($search) {
                      $q2->where('email', 'like', "%{$search}%");
                  });
            });
        }

        if (!empty($validated['filters']['class_id'])) {
            $query->where('class_id', $validated['filters']['class_id']);
        }

        if (!empty($validated['filters']['group'])) {
            $query->where('group', $validated['filters']['group']);
        }

        $count = $query->update([
            $validated['field'] => $validated['value'],
            'department_id' => session('selected_department_id')
        ]);

        return back()->with('success', "{$count} خوێندکار بە سەرکەوتوویی نوێکرانەوە");
    }


}

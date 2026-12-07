<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Subject;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TeacherPlanController extends Controller
{
    public function index(Request $request)
    {
        $teacher = Auth::user()->teacher;
        if (!$teacher) {
            return redirect()->route('home')->with('error', 'مامۆستا نەدۆزرایەوە.');
        }

        $query = Plan::with(['subject', 'grade'])
            ->where('teacher_id', $teacher->id)
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        if ($request->filled('group')) {
            $query->whereJsonContains('groups', $request->group);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $plans = $query->paginate(20)->withQueryString();

        $subjects = Subject::where('teacher_id', $teacher->id)->get(['id', 'name', 'subject_code']);

        return Inertia::render('TeacherPlan/Index', [
            'plans' => $plans,
            'subjects' => $subjects,
            'groups' => ['A', 'B', 'C', 'D'],
            'filters' => $request->only(['subject_id', 'date', 'group', 'search']),
        ]);
    }

    public function destroy($id)
    {
        $teacher = Auth::user()->teacher;
        if (!$teacher) {
            return back()->with('error', 'ڕێگەپێدراو نیت.');
        }

        $plan = Plan::where('id', $id)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $plan->delete();

        return back()->with('success', 'بابەتی پلانەکە بە سەرکەوتوویی سڕایەوە.');
    }

    public function update(Request $request, $id)
    {
        $teacher = Auth::user()->teacher;
        if (!$teacher) {
            return back()->with('error', 'ڕێگەپێدراو نیت.');
        }

        $plan = Plan::where('id', $id)
            ->where('teacher_id', $teacher->id)
            ->firstOrFail();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'groups' => 'nullable|array',
            'date' => 'required|date',
            'lesson_duration' => 'nullable|string|max:50',
        ], [
            'title.required' => 'تکایە ناونیشانی بابەت بنووسە.',
            'date.required' => 'تکایە بەروار دیاری بکە.',
        ]);

        $plan->update([
            'title' => $validated['title'],
            'groups' => $validated['groups'] ?? [],
            'date' => $validated['date'],
            'lesson_duration' => $validated['lesson_duration'] ?? $plan->lesson_duration,
        ]);

        return back()->with('success', 'بابەتی پلانەکە بە سەرکەوتوویی نوێکرایەوە.');
    }
}

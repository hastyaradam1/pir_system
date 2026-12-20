<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Models\Grade;
use App\Models\Question;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FeedbackController extends Controller
{

public function index(Request $request)
    {
        // Current education year
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }

        $currentEducationYear = $startDate->year . '-' . $endDate->year;
        $currentSeason = optional(Setting::first())->feedbackSeason ?? 's1';

        // Available years
        $availableYears = Feedback::query()->forDepartment()
            ->select('education_year')
            ->distinct()
            ->orderBy('education_year', 'desc')
            ->pluck('education_year')
            ->toArray();

        if (empty($availableYears)) {
            $availableYears = [$currentEducationYear];
        }

        // Filters
        $educationYear = $request->input('education_year', $currentEducationYear);
        $season = $request->input('season', $currentSeason);
        $gradeId = $request->input('grade_id');

        $grades = Grade::query()->forDepartment()
            ->orderBy('class_numeric')
            ->where('id', '!=', 10)
            ->get();

        // Main query: aggregates computed in SQL (no map() extra queries)
        $subjects = Subject::query()->forDepartment()
            ->whereHas('teacher.user', function ($q) {
                $q->where('name', '!=', 'Teacher');
            })
            ->with(['teacher.user', 'grades'])
            ->withCount([
                'feedbacks as total_feedbacks' => function ($q) use ($educationYear, $season, $gradeId) {
                    $q->where('education_year', $educationYear)
                      ->where('season', $season)
                      ->when($gradeId, fn ($q) => $q->where('grade_id', $gradeId));
                },
            ])
            ->withCount([
                'feedbacks as students_responded' => function ($q) use ($educationYear, $season, $gradeId) {
                    $q->select(DB::raw('COUNT(DISTINCT student_id)'))
                      ->where('education_year', $educationYear)
                      ->where('season', $season)
                      ->when($gradeId, fn ($q) => $q->where('grade_id', $gradeId));
                },
            ])
            ->withAvg([
                'feedbacks as average_rating' => function ($q) use ($educationYear, $season, $gradeId) {
                    $q->where('education_year', $educationYear)
                      ->where('season', $season)
                      ->when($gradeId, fn ($q) => $q->where('grade_id', $gradeId));
                }
            ], 'rating')
            ->orderBy('subject_code')
            ->orderBy('sort')
            ->get()
            ->each(function ($subject) {
                $subject->average_rating = $subject->average_rating
                    ? round((float) $subject->average_rating, 2)
                    : 0;
            });

        return Inertia::render('Feedback/Index', [
            'subjects' => $subjects,
            'grades' => $grades,
            'availableYears' => $availableYears,
            'filters' => [
                'education_year' => $educationYear,
                'season' => $season,
                'grade_id' => $gradeId,
            ],
            'currentEducationYear' => $currentEducationYear,
            'currentSeason' => $currentSeason,
        ]);
    }



    public function showSubjectFeedback(Request $request, $subjectId)
    {
        // Get current education year and season
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }
        $currentEducationYear = $startDate->year . '-' . $endDate->year;
        $currentSeason = Setting::first()->feedbackSeason ?? 's1';

        // Get filters from request or use defaults
        $educationYear = $request->input('education_year', $currentEducationYear);
        $season = $request->input('season', $currentSeason);
        $gradeId = $request->input('grade_id');

        $subject = Subject::with(['teacher.user', 'grades'])->forDepartment()
            ->findOrFail($subjectId);

        // Get all grades for filter
        $grades = Grade::orderBy('class_numeric')->get();

        // Get all questions
        $questions = Question::where('is_active', true)
            ->orderBy('id')
            ->get();

        // Get feedback stats per question with filters
        $feedbackStats = $questions->map(function ($question) use ($subjectId, $educationYear, $season, $gradeId) {
            $ratingsQuery = Feedback::where('subject_id', $subjectId)
                ->where('question_id', $question->id)
                ->where('education_year', $educationYear)
                ->where('season', $season);

            if ($gradeId) {
                $ratingsQuery->where('grade_id', $gradeId);
            }

            $ratings = $ratingsQuery
                ->select('rating', DB::raw('count(*) as count'))
                ->groupBy('rating')
                ->pluck('count', 'rating')
                ->toArray();

            // Calculate average
            $totalRatingsQuery = Feedback::where('subject_id', $subjectId)
                ->where('question_id', $question->id)
                ->where('education_year', $educationYear)
                ->where('season', $season);

            if ($gradeId) {
                $totalRatingsQuery->where('grade_id', $gradeId);
            }

            $totalRatings = $totalRatingsQuery->sum('rating');
            $totalCount = $totalRatingsQuery->count();

            $average = $totalCount > 0 ? round($totalRatings / $totalCount, 2) : 0;

            return [
                'question' => $question,
                'ratings_breakdown' => [
                    1 => $ratings[1] ?? 0,
                    2 => $ratings[2] ?? 0,
                    3 => $ratings[3] ?? 0,
                    4 => $ratings[4] ?? 0,
                    5 => $ratings[5] ?? 0,
                ],
                'average' => $average,
                'total_responses' => $totalCount
            ];
        });

        // Get student notes with filters
        $studentNotesQuery = Feedback::where('subject_id', $subjectId)
            ->where('education_year', $educationYear)
            ->where('season', $season)
            ->whereNotNull('note')
            ->where('note', '!=', '')
            ->with('student.user', 'student.class');

        if ($gradeId) {
            $studentNotesQuery->where('grade_id', $gradeId);
        }

        $studentNotes = $studentNotesQuery
            ->select('student_id', 'grade_id', 'note', 'created_at')
            ->distinct()
            ->latest()
            ->get();

        // Get grade-wise breakdown
        $gradeBreakdown = Feedback::where('subject_id', $subjectId)
            ->where('education_year', $educationYear)
            ->where('season', $season)
            ->when($gradeId, function ($query) use ($gradeId) {
                return $query->where('grade_id', $gradeId);
            })
            ->select('grade_id', DB::raw('count(distinct student_id) as student_count'), DB::raw('avg(rating) as avg_rating'))
            ->groupBy('grade_id')
            ->with('grade')
            ->get()
            ->map(function ($item) {
                return [
                    'grade' => $item->grade,
                    'student_count' => $item->student_count,
                    'average_rating' => round($item->avg_rating, 2)
                ];
            });

        return Inertia::render('Feedback/SubjectResults', [
            'subject' => $subject,
            'feedbackStats' => $feedbackStats,
            'studentNotes' => $studentNotes,
            'gradeBreakdown' => $gradeBreakdown,
            'grades' => $grades,
            'filters' => [
                'education_year' => $educationYear,
                'season' => $season,
                'grade_id' => $gradeId
            ],
            'currentEducationYear' => $currentEducationYear,
            'currentSeason' => $currentSeason
        ]);
    }


    /**
     * Questions Index
     */
    public function indexQuestions()
    {
        $questions = Question::orderBy('id')->get();
        

        return Inertia::render('Feedback/QuestionsIndex', [
            'questions' => $questions
        ]);
    }

    /**
     * Create Question Page
     */
    public function createQuestion()
    {
        return Inertia::render('Feedback/CreateQuestion');
    }

    /**
     * Store Question
     */
    public function storeQuestion(Request $request)
    {
        $validated = $request->validate([
            'question_text' => 'required|string|max:500',
            'is_active' => 'boolean'
        ], [
            'question_text.required' => 'پرسیار پێویستە',
            'question_text.max' => 'پرسیار نابێت لە ٥٠٠ پیت زیاتر بێت'
        ]);

        Question::create([
            'question_text' => $validated['question_text'],
            'is_active' => $validated['is_active'] ?? true
        ]);

        return redirect()->route('feedback.indexQuestions')
            ->with('success', 'پرسیار بە سەرکەوتوویی زیادکرا');
    }

    /**
     * Toggle Question Status
     */
    public function toggleQuestionStatus($questionId)
    {
        $question = Question::findOrFail($questionId);
        $question->update(['is_active' => !$question->is_active]);

        return redirect()->back()
            ->with('success', 'دۆخی پرسیار گۆڕدرا');
    }

    /**
     * Delete Question
     */
    public function deleteQuestion($questionId)
    {
        $question = Question::findOrFail($questionId);
        $question->delete();

        return redirect()->back()
            ->with('success', 'پرسیار سڕایەوە');
    }



public function updateQuestion(Request $request, $questionId)
{
    $validated = $request->validate([
        'question_text' => 'required|string|max:500',
        'is_active' => 'boolean'
    ], [
        'question_text.required' => 'پرسیار پێویستە',
        'question_text.max' => 'پرسیار نابێت لە ٥٠٠ پیت زیاتر بێت'
    ]);

    $question = Question::findOrFail($questionId);
    $question->update([
        'question_text' => $validated['question_text'],
        'is_active' => $validated['is_active'] ?? true
    ]);

    return redirect()->route('feedback.indexQuestions')
        ->with('success', 'پرسیار بە سەرکەوتوویی نوێکرایەوە');
}




    public function studentIndex()
    {
        $student = Student::where('user_id', Auth::id())
            ->with('class.subjects')
            ->first();

        if (!$student) {
            return redirect()->back()->with('error', 'خوێندکار نەدۆزرایەوە');
        }

        $subjects = $student->class ? $student->class->subjects : collect();

        // Calculate current season and year
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }
        $education_year = $startDate->year . '-' . $endDate->year;
        $season = Setting::first()->feedbackSeason;

        // Check which subjects already have feedback
        $subjectsWithFeedback = $subjects->map(function ($subject) use ($student, $education_year, $season) {
            $hasFeedback = Feedback::where('student_id', $student->id)
                ->where('subject_id', $subject->id)
                ->where('education_year', $education_year)
                ->where('season', $season)
                ->exists();

            $subject->has_feedback = $hasFeedback;
            return $subject;
        });

        return Inertia::render('Student_Pages/FeedbackIndex', [
            'subjects' => $subjectsWithFeedback,
            'student' => $student,
 
        ]);
    }

    public function feedbackCreate($subjectId)
    {
        $student = Student::where('user_id', Auth::id())
            ->with('class.subjects')
            ->first();

        if (!$student) {
            return redirect()->back()->with('error', 'خوێندکار نەدۆزرایەوە');
        }

        if (!$student->class || !$student->class_id) {
            return redirect()->back()->with('error', 'پۆلەکە زانیاری تەواو نییە');
        }

        // Check if the subject belongs to the student's grade
        $subjectBelongsToGrade = $student->class->subjects()->where('subjects.id', $subjectId)->exists();

        if (!$subjectBelongsToGrade) {
            return redirect()->route('student.feedback')
                ->with('error', 'ئەم بابەتە بۆ پۆلەکەت نییە');
        }

        $subject = Subject::with('teacher.user')->forDepartment()->findOrFail($subjectId);

        // Calculate current season and year
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }
        $education_year = $startDate->year . '-' . $endDate->year;
        $season = Setting::first()->feedbackSeason;

        // Check if feedback already exists
        $existingFeedback = Feedback::where('student_id', $student->id)
            ->where('subject_id', $subjectId)
            ->where('education_year', $education_year)
            ->where('season', $season)
            ->exists();

        if ($existingFeedback) {
            return redirect()->route('student.feedback')
                ->with('warning', 'تۆ پێشتر فیدباکت بۆ ئەم بابەتە ناردووە لەم وەرزە');
        }

        // Get active questions
        $questions = Question::where('is_active', true)
            ->orderBy('id')
            ->get();

        return Inertia::render('Student_Pages/FeedbackCreate', [
            'subject' => $subject,
            'student' => $student,
            'questions' => $questions,
        ]);
    }

    /**
     * Store feedback
     */
    public function feedbackStore(Request $request, $subjectId)
    {
        $student = Student::where('user_id', Auth::id())
            ->with('class')
            ->first();

        if (!$student) {
            return redirect()->back()->with('error', 'خوێندکار نەدۆزرایەوە');
        }

        if (!$student->class || !$student->class_id) {
            return redirect()->back()->with('error', 'پۆلەکە زانیاری تەواو نییە');
        }

        // Check if subject exists AND belongs to student's grade
        $subject = Subject::with('teacher.user')->forDepartment()
            ->whereHas('grades', function ($query) use ($student) {
                $query->where('grades.id', $student->class_id);
            })
            ->find($subjectId);

        if (!$subject) {
            return redirect()->route('student.feedback')
                ->with('error', 'ئەم بابەتە بۆ پۆلەکەت نییە');
        }

        // Validate the request
        $validated = $request->validate([
            'ratings' => 'required|array',
            'ratings.*.question_id' => 'required|exists:questions,id',
            'ratings.*.rating' => 'required|integer|min:1|max:5',
            'note' => 'nullable|string|max:1000',
        ], [
            'ratings.required' => 'تکایە هەموو پرسیارەکان هەڵبسەنگێنە',
            'ratings.*.rating.required' => 'تکایە هەڵسەنگاندن بکە',
            'ratings.*.rating.min' => 'کەمترین هەڵسەنگاندن ١ە',
            'ratings.*.rating.max' => 'زۆرترین هەڵسەنگاندن ٥ە',
            'note.max' => 'تێبینی نابێت لە ١٠٠٠ پیت زیاتر بێت'
        ]);

        // Calculate current season and year
        $today = Carbon::today();
        if ($today->month >= 8) {
            $startDate = Carbon::create($today->year, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year + 1, 7, 31)->endOfDay();
        } else {
            $startDate = Carbon::create($today->year - 1, 8, 1)->startOfDay();
            $endDate = Carbon::create($today->year, 7, 31)->endOfDay();
        }
        $education_year = $startDate->year . '-' . $endDate->year;
        $season = Setting::first()->feedbackSeason;

        // Check for existing feedback
        $existingFeedback = Feedback::where('student_id', $student->id)
            ->where('subject_id', $subjectId)
            ->where('education_year', $education_year)
            ->where('season', $season)
            ->exists();

        if ($existingFeedback) {
            return redirect()->route('student.feedback')
                ->with('error', 'تۆ پێشتر فیدباکت بۆ ئەم بابەتە ناردووە');
        }

        // Store new feedback for each question
        foreach ($validated['ratings'] as $rating) {
            $questionExists = Feedback::where('student_id', $student->id)
                ->where('subject_id', $subjectId)
                ->where('question_id', $rating['question_id'])
                ->where('education_year', $education_year)
                ->where('season', $season)
                ->exists();

            if (!$questionExists) {
                Feedback::create([
                    'department_id' => $student->department_id ?? $subject->department_id ?? session('selected_department_id'),
                    'student_id' => $student->id,
                    'grade_id' => $student->class_id,
                    'subject_id' => $subjectId,
                    'teacher_id' => $subject->teacher_id,
                    'question_id' => $rating['question_id'],
                    'rating' => $rating['rating'],
                    'note' => $validated['note'] ?? null,
                    'education_year' => $education_year,
                    'season' => $season,
                    'is_read' => false
                ]);
            }
        }

        // ✅ CHECK IF ALL SUBJECTS HAVE FEEDBACK
        $this->checkAndUpdateAllowShowResult($student, $education_year, $season);

        return redirect()->route('student.feedback')
            ->with('success', 'سوپاس! فیدباکەکەت بە سەرکەوتوویی نێردرا 💚');
    }


    private function checkAndUpdateAllowShowResult($student, $education_year, $season)
    {
        // Get all subjects for the student's grade
        $totalSubjects = $student->class->subjects()->count();

        // Get distinct subjects the student has given feedback for in this season/year
        $feedbackSubjectsCount = Feedback::where('student_id', $student->id)
            ->where('education_year', $education_year)
            ->where('season', $season)
            ->distinct('subject_id')
            ->count('subject_id');

        // If feedback completed for all subjects, allow showing results
        if ($feedbackSubjectsCount >= $totalSubjects && $totalSubjects > 0) {
            $student->update(['allow_show_result' => 1]);
        } else {
            $student->update(['allow_show_result' => 0]);
        }
    }
}

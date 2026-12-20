<?php

namespace App\Http\Controllers;

use App\Exports\FutureStageChoicesExport;
use App\Models\FutureStageChoice;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FutureStageChoiceController extends Controller
{
    private const THIRD_STAGE_CLASS_ID = 3;

    public function create(): Response
    {
        $student = $this->thirdStageStudent();
        $educationYear = $this->currentEducationYear();
        $choice = $student->futureStageChoice()
            ->where('education_year', $educationYear)
            ->first();

        $closesAt = Setting::first()?->future_stage_closes_at;

        return Inertia::render('FutureStage/Student', [
            'enabled' => $this->isEnabled(),
            'closesAt' => $closesAt?->format('Y-m-d\TH:i:s'),
            'educationYear' => $educationYear,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'class_name' => $student->class?->class_name,
            ],
            'options' => $this->options(),
            'currentChoices' => $choice ? [
                'choice_1' => $choice->choice_1,
                'choice_2' => $choice->choice_2,
                'choice_3' => $choice->choice_3,
            ] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->isEnabled(), 403);

        $student = $this->thirdStageStudent();
        $educationYear = $this->currentEducationYear();

        $optionKeys = array_keys(FutureStageChoice::OPTIONS);

        $validated = $request->validate([
            'choice_1' => ['required', Rule::in($optionKeys)],
            'choice_2' => ['required', Rule::in($optionKeys), 'different:choice_1'],
            'choice_3' => ['required', Rule::in($optionKeys), 'different:choice_1', 'different:choice_2'],
        ]);

        FutureStageChoice::updateOrCreate(
            [
                'student_id' => $student->id,
                'education_year' => $educationYear,
            ],
            [
                'department_id' => $student->department_id,
                'choice_1' => $validated['choice_1'],
                'choice_2' => $validated['choice_2'],
                'choice_3' => $validated['choice_3'],
            ],
        );

        return back()->with('success', 'هەڵبژاردنەکانت بە سەرکەوتوویی پاشەکەوت کران.');
    }

    public function adminIndex(Request $request): Response
    {
        $educationYear = $request->input('education_year', $this->currentEducationYear());
        $educationYears = FutureStageChoice::query()
            ->select('education_year')
            ->distinct()
            ->orderByDesc('education_year')
            ->pluck('education_year')
            ->push($this->currentEducationYear())
            ->unique()
            ->sortDesc()
            ->values();

        $choices = FutureStageChoice::query()
            ->with(['student.class'])
            ->forDepartment()
            ->where('education_year', $educationYear)
            ->whereHas('student', fn ($query) => $query->where('class_id', self::THIRD_STAGE_CLASS_ID))
            ->latest()
            ->get();

        // Count how many students picked each option as their 1st choice
        $firstChoiceCounts = collect(FutureStageChoice::OPTIONS)
            ->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'count' => $choices->where('choice_1', $value)->count(),
            ])
            ->values();

        $totalThirdStageStudents = Student::forDepartment()->where('class_id', self::THIRD_STAGE_CLASS_ID)->count();
        $closesAt = Setting::first()?->future_stage_closes_at;

        return Inertia::render('FutureStage/Admin', [
            'enabled' => $this->isEnabled(),
            'closesAt' => $closesAt?->format('Y-m-d\TH:i:s'),
            'educationYear' => $educationYear,
            'educationYears' => $educationYears,
            'options' => $this->options(),
            'counts' => $firstChoiceCounts,
            'totalThirdStageStudents' => $totalThirdStageStudents,
            'submittedCount' => $choices->count(),
            'choices' => $choices->map(fn (FutureStageChoice $choice) => [
                'id' => $choice->id,
                'choice_1' => $choice->choice_1,
                'choice_2' => $choice->choice_2,
                'choice_3' => $choice->choice_3,
                'choice_1_label' => $choice->choiceLabel(1),
                'choice_2_label' => $choice->choiceLabel(2),
                'choice_3_label' => $choice->choiceLabel(3),
                'education_year' => $choice->education_year,
                'created_at' => $choice->created_at?->timestamp,
                'updated_at' => $choice->updated_at?->timestamp,
                'student' => [
                    'id' => $choice->student?->id,
                    'name' => $choice->student?->name,
                    'serial_number' => $choice->student?->serial_number,
                    'group' => $choice->student?->group,
                    'class_name' => $choice->student?->class?->class_name,
                ],
            ])->values(),
        ]);
    }

    public function setDeadline(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'closes_at' => ['nullable', 'date'],
        ]);

        $settings = Setting::firstOrCreate([]);
        $settings->update([
            'future_stage_closes_at' => $validated['closes_at'],
        ]);

        if ($validated['closes_at']) {
            $formatted = Carbon::parse($validated['closes_at'])->format('Y-m-d H:i');

            return back()->with('success', "کاتی داخستنی فۆڕم دانرا بۆ: {$formatted}");
        }

        return back()->with('success', 'کاتی داخستن لابرا – فۆڕم ناچالاکە.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $educationYear = $request->input('education_year', $this->currentEducationYear());
        $safeYear = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $educationYear);

        return Excel::download(
            new FutureStageChoicesExport($educationYear),
            'future-stage-choices-' . $safeYear . '.xlsx'
        );
    }

    private function thirdStageStudent(): Student
    {
        $student = auth()->user()?->student()->with(['class', 'futureStageChoice'])->first();

        abort_unless($student && (int) $student->class_id === self::THIRD_STAGE_CLASS_ID, 403);

        return $student;
    }

    private function options(): array
    {
        return collect(FutureStageChoice::OPTIONS)
            ->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }

    /**
     * The form is enabled when a future deadline exists and hasn't passed yet.
     */
    private function isEnabled(): bool
    {
        $closesAt = Setting::first()?->future_stage_closes_at;

        if (! $closesAt) {
            return false;
        }

        return Carbon::now()->lt($closesAt);
    }

    private function currentEducationYear(): string
    {
        $today = Carbon::now();
        $startYear = $today->month >= 8 ? $today->year : $today->year - 1;

        return $startYear . '-' . ($startYear + 1);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Grade;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class StudentBadgeController extends Controller
{
    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /**
     * Normalize required stage IDs from settings (null/empty means Stage 1 by default).
     *
     * @return int[]
     */
    public static function getRequiredStageIds(): array
    {
        $raw = Setting::first()?->badge_required_stages;

        if (!is_array($raw) || empty($raw)) {
            $defaultStageIds = Grade::withoutGlobalScopes()
                ->where(function ($q) {
                    $q->where('class_numeric', 1)
                        ->orWhere('class_name', 'like', '%یەکەم%')
                        ->orWhere('class_name', 'like', '%١%')
                        ->orWhere('class_name', 'like', '%1%');
                })
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            return array_values(array_unique(array_filter($defaultStageIds, fn ($id) => $id > 0)));
        }

        return array_values(array_unique(array_filter(
            array_map(fn ($id) => (int) $id, $raw),
            fn ($id) => $id > 0
        )));
    }

    public static function isStageRequiredForBadge(?int $classId): bool
    {
        if (!$classId) {
            return false;
        }

        return in_array((int) $classId, self::getRequiredStageIds(), true);
    }

    /**
     * Display the student badge studio focused on Stage 1 (قۆناغی یەکەم).
     */
    public function index(Request $request)
    {
        $selectedDepartmentId = Student::getSelectedDepartmentId();
        $requiredStageIds = self::getRequiredStageIds();

        $stageOneGrades = Grade::withoutGlobalScopes()
            ->whereIn('id', $requiredStageIds)
            ->orderBy('class_numeric')
            ->orderBy('id')
            ->get(['id', 'class_name', 'class_numeric', 'department_id']);

        $allGrades = Grade::withoutGlobalScopes()
            ->where('id', '!=', 10)
            ->orderBy('class_numeric')
            ->orderBy('id')
            ->get(['id', 'class_name', 'class_numeric', 'department_id']);

        $requiredStageOptions = Grade::withoutGlobalScopes()
            ->where('id', '!=', 10)
            ->orderBy('class_numeric')
            ->orderBy('id')
            ->get(['id', 'class_name', 'class_numeric', 'department_id']);

        $selectedGradeId = $request->integer('class_id') ?: null;
        $group = $request->string('group')->toString();
        $search = trim($request->string('search')->toString());
        $stageScope = $request->string('stage_scope')->toString() ?: 'stage_one';

        $studentsQuery = Student::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->with([
            'class' => fn ($q) => $q->withoutGlobalScopes(),
            'department' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        if ($stageScope === 'stage_one') {
            if (!empty($requiredStageIds)) {
                $studentsQuery->whereIn('class_id', $requiredStageIds);
            } else {
                $studentsQuery->whereRaw('1 = 0');
            }
        }

        if ($selectedGradeId) {
            $studentsQuery->where('class_id', $selectedGradeId);
        }

        if ($group !== '' && in_array($group, ['A', 'B', 'C', 'D'], true)) {
            $studentsQuery->where('group', $group);
        }

        if ($search !== '') {
            $studentsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('zh_tomar', 'like', "%{$search}%");
            });
        }

        $students = $studentsQuery
            ->orderBy('group')
            ->orderBy('sort_name')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'class_id',
                'department_id',
                'zh_tomar',
                'serial_number',
                'phone_number',
                'gender',
                'blood_group',
                'badge_photo',
                'group',
            ])
            ->map(function (Student $student) {
                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'class_id' => $student->class_id,
                    'department_id' => $student->department_id,
                    'zh_tomar' => $student->zh_tomar,
                    'serial_number' => $student->serial_number,
                    'phone_number' => $student->phone_number,
                    'gender' => $student->gender,
                    'blood_group' => $student->blood_group,
                    'badge_photo' => $student->badge_photo,
                    'badge_photo_url' => self::badgePhotoUrl($student),
                    'group' => $student->group,
                    'class' => $student->class ? [
                        'id' => $student->class->id,
                        'class_name' => $student->class->class_name,
                    ] : null,
                    'department' => $student->department ? [
                        'id' => $student->department->id,
                        'name' => $student->department->name,
                    ] : null,
                ];
            })
            ->values();

        $departments = Department::where('is_active', true)->orderBy('id')->get(['id', 'name', 'slug']);

        return Inertia::render('Student/Badges', [
            'students' => $students,
            'stageOneGrades' => $stageOneGrades,
            'allGrades' => $allGrades,
            'requiredStageOptions' => $requiredStageOptions,
            'departments' => $departments,
            'bloodGroups' => self::BLOOD_GROUPS,
            'requiredStageIds' => $requiredStageIds,
            'selectedDepartmentId' => $selectedDepartmentId,
            'defaults' => [
                'institute_name' => 'پەیمانگەی ڕانیەی ناحکومی',
                'academic_year' => '2026 - 2027',
                'issue_date' => now()->format('Y/m/d'),
                'expiry_date' => '2031/10/01',
                'brand_code' => 'PIR',
                'brand_subtext' => 'PRIVATE INSTITUTE OF RANYA',
            ],
            'filters' => [
                'class_id' => $selectedGradeId,
                'group' => $group,
                'search' => $search,
                'stage_scope' => $stageScope,
            ],
        ]);
    }

    /**
     * Save blood group and/or upload a badge photo for a student.
     */
    public function updateInfo(Request $request, int $student)
    {
        $studentModel = Student::withoutGlobalScopes()->findOrFail($student);

        $validated = $request->validate([
            'blood_group' => ['nullable', 'string', 'in:' . implode(',', self::BLOOD_GROUPS)],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:4096'],
        ], [
            'blood_group.in' => 'گروپی خوێن نادروستە.',
            'photo.image' => 'فایلەکە دەبێت وێنە بێت.',
            'photo.mimes' => 'تەنها وێنەی جۆری JPG, PNG, WEBP قبوڵ دەکرێت.',
            'photo.max' => 'قەبارەی وێنە نابێت لە ٤ مێگابایت زیاتر بێت.',
        ]);

        $updates = [];

        if ($request->has('blood_group')) {
            $updates['blood_group'] = $validated['blood_group'] ?: null;
        }

        if ($request->hasFile('photo')) {
            $updates['badge_photo'] = self::storeBadgePhotoAsWebp($request->file('photo'), $studentModel);
        }

        if (!empty($updates)) {
            Student::withoutGlobalScopes()
                ->where('id', $studentModel->id)
                ->update($updates);
            $studentModel = Student::withoutGlobalScopes()->findOrFail($studentModel->id);
        }

        return response()->json([
            'ok' => true,
            'blood_group' => $studentModel->blood_group,
            'badge_photo' => $studentModel->badge_photo,
            'badge_photo_url' => self::badgePhotoUrl($studentModel),
        ]);
    }

    /**
     * Build the authenticated route URL for a student's badge photo stored in private storage.
     */
    public static function badgePhotoUrl(?Student $student): ?string
    {
        if (!$student || blank(trim((string) $student->badge_photo))) {
            return null;
        }

        return route('student-badges.photo.show', [
            'student' => $student->id,
            'v' => substr(md5((string) $student->badge_photo), 0, 10),
        ]);
    }

    /**
     * Stream a student's badge photo directly from private storage (storage/app/private).
     */
    public function showPhoto(Request $request, int $student)
    {
        $user = Auth::user();
        if (!$user) {
            abort(403);
        }

        if ($user->hasRole('Student')) {
            $ownStudent = $user->student()->withoutGlobalScopes()->first();
            if (!$ownStudent || (int) $ownStudent->id !== (int) $student) {
                abort(403);
            }
        }

        $studentModel = Student::withoutGlobalScopes()->findOrFail($student);
        $path = trim((string) $studentModel->badge_photo);
        if ($path === '') {
            abort(404);
        }

        if (Storage::disk('local')->exists($path)) {
            return response()->file(Storage::disk('local')->path($path), [
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        if (str_starts_with($path, 'storage/')) {
            $publicRel = substr($path, strlen('storage/'));
            if ($publicRel !== '' && Storage::disk('public')->exists($publicRel)) {
                return response()->file(Storage::disk('public')->path($publicRel), [
                    'Cache-Control' => 'private, max-age=86400',
                ]);
            }
        } elseif (Storage::disk('public')->exists($path)) {
            return response()->file(Storage::disk('public')->path($path), [
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        if (File::exists(public_path($path))) {
            return response()->file(public_path($path), [
                'Cache-Control' => 'private, max-age=86400',
            ]);
        }

        abort(404);
    }

    /**
     * Always convert and store a student badge photo as a compact WebP file.
     *
     * @throws ValidationException
     */
    public static function storeBadgePhotoAsWebp(UploadedFile $file, Student $student): string
    {
        $storageDir = 'student_badges';
        $disk = Storage::disk('local');
        if (!$disk->exists($storageDir)) {
            $disk->makeDirectory($storageDir);
        }

        $filename = 'student_' . $student->id . '_' . Str::random(10) . '.webp';
        $storageRelPath = $storageDir . '/' . $filename;
        $targetPath = $disk->path($storageRelPath);
        $absDir = dirname($targetPath);
        if (!File::isDirectory($absDir)) {
            File::makeDirectory($absDir, 0755, true);
        }
        $saved = false;

        if (function_exists('imagewebp')) {
            $realPath = $file->getRealPath();
            $rawContent = $realPath ? file_get_contents($realPath) : false;
            $img = $rawContent !== false ? @imagecreatefromstring($rawContent) : false;

            if ($img === false && $realPath) {
                $mime = strtolower((string) $file->getMimeType());
                $img = match ($mime) {
                    'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
                    'image/jpeg', 'image/jpg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($realPath) : false,
                    'image/png' => function_exists('imagecreatefrompng') ? @imagecreatefrompng($realPath) : false,
                    default => false,
                };
            }

            if ($img !== false) {
                if (function_exists('exif_read_data') && in_array(strtolower((string) $file->getMimeType()), ['image/jpeg', 'image/jpg'], true)) {
                    $exif = @exif_read_data($realPath);
                    $orientation = (int) ($exif['Orientation'] ?? 1);
                    $angle = match ($orientation) {
                        3 => 180,
                        6 => -90,
                        8 => 90,
                        default => 0,
                    };
                    if ($angle !== 0) {
                        $rotated = imagerotate($img, $angle, 0);
                        if ($rotated !== false) {
                            imagedestroy($img);
                            $img = $rotated;
                        }
                    }
                }

                $w = imagesx($img);
                $h = imagesy($img);
                $maxW = 480;
                $maxH = 600;
                if ($w > $maxW || $h > $maxH) {
                    $ratio = min($maxW / max($w, 1), $maxH / max($h, 1));
                    $nw = max(1, (int) round($w * $ratio));
                    $nh = max(1, (int) round($h * $ratio));
                    $resized = imagecreatetruecolor($nw, $nh);
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                    imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    imagedestroy($img);
                    $img = $resized;
                }

                if (!imageistruecolor($img)) {
                    imagepalettetotruecolor($img);
                }
                imagealphablending($img, true);
                imagesavealpha($img, true);

                $saved = imagewebp($img, $targetPath, 82) && File::exists($targetPath) && File::size($targetPath) > 0;
                if (!$saved && function_exists('imagejpeg')) {
                    $filename = 'student_' . $student->id . '_' . Str::random(10) . '.jpg';
                    $storageRelPath = $storageDir . '/' . $filename;
                    $targetPath = $disk->path($storageRelPath);
                    $saved = imagejpeg($img, $targetPath, 85) && File::exists($targetPath) && File::size($targetPath) > 0;
                }
                imagedestroy($img);
            }
        }

        if (!$saved) {
            $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg'));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $ext = 'jpg';
            }
            $filename = 'student_' . $student->id . '_' . Str::random(10) . '.' . $ext;
            $stored = $file->storeAs($storageDir, $filename, 'local');
            if ($stored && $disk->exists($stored)) {
                $storageRelPath = $stored;
                $saved = true;
            }
        }

        if (!$saved) {
            if (File::exists($targetPath)) {
                File::delete($targetPath);
            }
            throw ValidationException::withMessages([
                'photo' => 'نەتوانرا وێنەکە بە شێوازی WebP پاشەکەوت بکرێت. تکایە وێنەیەکی دروست هەڵبژێرە یان دڵنیابە لە چالاکبوونی GD WebP لە سێرڤەر.',
            ]);
        }

        self::deleteStoredBadgePhoto($student->badge_photo);

        return $storageRelPath;
    }

    /**
     * Delete a stored badge photo from private local storage, public storage, or legacy public/uploads.
     */
    public static function deleteStoredBadgePhoto(?string $path): void
    {
        if (!$path) {
            return;
        }

        if (Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
            return;
        }

        if (str_starts_with($path, 'storage/')) {
            $relative = substr($path, strlen('storage/'));
            if ($relative !== '' && Storage::disk('public')->exists($relative)) {
                Storage::disk('public')->delete($relative);
            }
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
            return;
        }

        if (File::exists(public_path($path))) {
            File::delete(public_path($path));
        }
    }

    /**
     * Remove a student's badge photo cleanly from disk and DB.
     */
    public function deletePhoto(int $student)
    {
        $studentModel = Student::withoutGlobalScopes()->findOrFail($student);

        self::deleteStoredBadgePhoto($studentModel->badge_photo);

        Student::withoutGlobalScopes()
            ->where('id', $studentModel->id)
            ->update(['badge_photo' => null]);

        return response()->json([
            'ok' => true,
            'badge_photo' => null,
            'badge_photo_url' => null,
        ]);
    }

    /**
     * Save which grades/stages require students to submit blood group & live photo.
     */
    public function updateRequiredStages(Request $request)
    {
        $validated = $request->validate([
            'stage_ids' => ['nullable', 'array'],
            'stage_ids.*' => ['integer', 'exists:grades,id'],
        ], [
            'stage_ids.array' => 'لیستی قۆناغەکان نادروستە.',
            'stage_ids.*.integer' => 'ناسنامەی قۆناغ دەبێت ژمارە بێت.',
            'stage_ids.*.exists' => 'یەکێک لە قۆناغە هەڵبژێردراوەکان بوونی نییە.',
        ]);

        $stageIds = array_values(array_unique(array_filter(
            array_map(fn ($id) => (int) $id, $validated['stage_ids'] ?? []),
            fn ($id) => $id > 0 && $id !== 10
        )));

        $setting = Setting::first();
        if ($setting) {
            $setting->update(['badge_required_stages' => $stageIds]);
        } else {
            Setting::create(['badge_required_stages' => $stageIds]);
        }

        return response()->json([
            'ok' => true,
            'requiredStageIds' => $stageIds,
        ]);
    }

    /**
     * Render a dedicated print-ready A4 sheet matching the exact vertical ID badge design.
     */
    public function print(Request $request)
    {
        $selectedDepartmentId = Student::getSelectedDepartmentId();
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($v) => (int) trim($v))
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values();

        $requiredStageIds = self::getRequiredStageIds();

        $query = Student::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->with([
            'class' => fn ($q) => $q->withoutGlobalScopes(),
            'department' => fn ($q) => $q->withoutGlobalScopes(),
        ]);

        if ($ids->isNotEmpty()) {
            $query->whereIn('id', $ids->all());
        } else {
            $classId = $request->integer('class_id');
            $group = $request->string('group')->toString();
            $search = trim($request->string('search')->toString());
            $stageScope = $request->string('stage_scope')->toString() ?: 'stage_one';

            if ($stageScope === 'stage_one') {
                if (!empty($requiredStageIds)) {
                    $query->whereIn('class_id', $requiredStageIds);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }

            if ($classId) {
                $query->where('class_id', $classId);
            }

            if ($group !== '' && in_array($group, ['A', 'B', 'C', 'D'], true)) {
                $query->where('group', $group);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('serial_number', 'like', "%{$search}%")
                        ->orWhere('zh_tomar', 'like', "%{$search}%");
                });
            }
        }

        $students = $query
            ->orderBy('group')
            ->orderBy('sort_name')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'class_id',
                'department_id',
                'zh_tomar',
                'serial_number',
                'phone_number',
                'gender',
                'blood_group',
                'badge_photo',
                'group',
            ]);

        if ($ids->isNotEmpty()) {
            $orderMap = $ids->flip();
            $students = $students->sortBy(fn (Student $s) => $orderMap->get($s->id, 999999))->values();
        }

        $cardSize = in_array($request->query('card_size'), ['cr80', 'medium', 'large'], true)
            ? $request->query('card_size')
            : 'cr80';

        $theme = in_array($request->query('theme'), ['navy', 'emerald', 'royal', 'crimson'], true)
            ? $request->query('theme')
            : 'navy';

        $orientation = in_array($request->query('orientation'), ['portrait', 'landscape'], true)
            ? $request->query('orientation')
            : 'portrait';

        $options = [
            'institute_name' => trim((string) $request->query('institute_name', 'پەیمانگەی ڕانیەی ناحکومی')) ?: 'پەیمانگەی ڕانیەی ناحکومی',
            'academic_year' => trim((string) $request->query('academic_year', '2026 - 2027')) ?: '2026 - 2027',
            'issue_date' => trim((string) $request->query('issue_date', now()->format('Y/m/d'))) ?: now()->format('Y/m/d'),
            'expiry_date' => trim((string) $request->query('expiry_date', '2031/10/01')) ?: '2031/10/01',
            'brand_code' => trim((string) $request->query('brand_code', 'PIR')) ?: 'PIR',
            'brand_subtext' => trim((string) $request->query('brand_subtext', 'PRIVATE INSTITUTE OF RANYA')),
            'theme' => $theme,
            'card_size' => $cardSize,
            'orientation' => $orientation,
            'show_logos' => filter_var($request->query('show_logos', '1'), FILTER_VALIDATE_BOOLEAN),
            'show_cut_marks' => filter_var($request->query('show_cut_marks', '1'), FILTER_VALIDATE_BOOLEAN),
        ];

        return view('print.student_badges_print', [
            'students' => $students,
            'options' => $options,
        ]);
    }
}

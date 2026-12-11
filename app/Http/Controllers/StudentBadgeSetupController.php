<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StudentBadgeSetupController extends Controller
{
    public function show(): Response|RedirectResponse
    {
        $user = Auth::user();
        $student = $user?->student()->withoutGlobalScopes()->with(['class', 'department'])->first();

        if (!$student) {
            return redirect()->route('home');
        }

        if (!StudentBadgeController::isStageRequiredForBadge((int) $student->class_id)) {
            return redirect()->route('home');
        }

        if (filled(trim((string) $student->blood_group)) && filled(trim((string) $student->badge_photo))) {
            return redirect()->route('home');
        }

        return Inertia::render('Student/BadgeSetup', [
            'bloodGroups' => StudentBadgeController::BLOOD_GROUPS,
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'serial_number' => $student->serial_number,
                'zh_tomar' => $student->zh_tomar,
                'group' => $student->group,
                'blood_group' => $student->blood_group,
                'badge_photo' => $student->badge_photo,
                'badge_photo_url' => $student->badge_photo ? asset($student->badge_photo) : null,
                'class_name' => $student->class?->class_name,
                'department_name' => $student->department?->name,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $student = $user?->student()->withoutGlobalScopes()->first();

        if (!$student) {
            return redirect()->route('home');
        }

        $requiresPhoto = blank(trim((string) $student->badge_photo));

        $validated = $request->validate([
            'blood_group' => ['required', 'string', 'in:' . implode(',', StudentBadgeController::BLOOD_GROUPS)],
            'photo' => [
                $requiresPhoto ? 'required' : 'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:4096',
            ],
        ], [
            'blood_group.required' => 'تکایە گروپی خوێنەکەت دیاری بکە.',
            'blood_group.in' => 'گروپی خوێن نادروستە.',
            'photo.required' => 'تکایە وێنەی ڕاستەوخۆ بگرە.',
            'photo.image' => 'فایلەکە دەبێت وێنە بێت.',
            'photo.mimes' => 'تەنها وێنەی جۆری JPG, PNG, WEBP قبوڵ دەکرێت.',
            'photo.max' => 'قەبارەی وێنە نابێت لە ٤ مێگابایت زیاتر بێت.',
        ]);

        $updates = [
            'blood_group' => $validated['blood_group'],
        ];

        if ($request->hasFile('photo')) {
            $dir = 'uploads/student_badges';
            $absDir = public_path($dir);
            if (!File::isDirectory($absDir)) {
                File::makeDirectory($absDir, 0755, true);
            }

            if ($student->badge_photo && File::exists(public_path($student->badge_photo))) {
                File::delete(public_path($student->badge_photo));
            }

            $file = $request->file('photo');
            $savedAsWebp = false;
            $filename = 'student_' . $student->id . '_' . Str::random(10) . '.webp';
            $targetPath = $absDir . DIRECTORY_SEPARATOR . $filename;

            if (function_exists('imagewebp')) {
                $rawContent = @file_get_contents($file->getRealPath());
                $img = $rawContent ? @imagecreatefromstring($rawContent) : false;
                if ($img !== false) {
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
                    imagepalettetotruecolor($img);
                    imagealphablending($img, true);
                    imagesavealpha($img, true);
                    $savedAsWebp = (bool) @imagewebp($img, $targetPath, 82);
                    imagedestroy($img);
                }
            }

            if (!$savedAsWebp) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webp');
                $filename = 'student_' . $student->id . '_' . Str::random(10) . '.' . $ext;
                $file->move($absDir, $filename);
            }

            $updates['badge_photo'] = $dir . '/' . $filename;
        }

        Student::withoutGlobalScopes()
            ->where('id', $student->id)
            ->update($updates);

        return redirect()->route('home')->with('success', 'گروپی خوێن و وێنەکەت بە سەرکەوتوویی پاشەکەوت کران.');
    }
}

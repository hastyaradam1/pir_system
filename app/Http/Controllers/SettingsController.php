<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = Setting::first();

        return Inertia::render('Settings/Index', [
            'settings' => $settings ? [
                'start_hour' => date('H:i', strtotime($settings->start_hour)),
                'end_hour' => date('H:i', strtotime($settings->end_hour)),
                'allowed_days' => $settings->allowed_days ?? [],
                'student_login' => $settings->student_login,
                'single_lesson_duration' => $settings->single_lesson_duration,
                'double_lesson_duration' => $settings->double_lesson_duration,
                'period_start' => $settings->period_start  ?? null,
                'period_end' => $settings->period_end ?? null,
                'allow_rozhana_s1' => $settings->allow_rozhana_s1,
                'allow_practically_s1' => $settings->allow_practically_s1,
                'allow_theory_s1' => $settings->allow_theory_s1,
                'allow_rozhana_s2' => $settings->allow_rozhana_s2,
                'allow_practically_s2' => $settings->allow_practically_s2,
                'allow_theory_s2' => $settings->allow_theory_s2,
                'allow_teacher_exam_papers' => (bool) ($settings->allow_teacher_exam_papers ?? true),
                'allow_student_show_marks' => $settings->allow_student_show_marks,
                'allow_student_show_results' => $settings->allow_student_show_results,
                'season' => $settings->season,
                'feedbackSeason' => $settings->feedbackSeason,
                'manager' => $settings->manager,
                'signature_image' => $settings->signature_image,
            ] : null,
        ]);
    }

    public function update(Request $request)
{
    $messages = [
        'allowed_days.array' => 'تکایە یان هەندێ ڕۆژ هەڵبژێرە',
        'start_hour.required' => 'تکایە کاتی دەستپێکردن بنووسە',
        'start_hour.date_format' => 'کاتی دەستپێکردن دەبێت لە فۆرماتی HH:MM بێت',
        'end_hour.required' => 'تکایە کاتی کۆتایی بنووسە',
        'end_hour.date_format' => 'کاتی کۆتایی دەبێت لە فۆرماتی HH:MM بێت',
        'student_login.required' => 'تکایە ڕێگەی چوونەژوورەوەی خوێندکار دیاری بکە',
        'student_login.in' => 'نرخی ڕێگەی چوونەژوورەوە دەبێت 0 یان 1 بێت',
        'single_lesson_duration.required' => 'تکایە ماوەی وانەی تاک دیاری بکە',
        'single_lesson_duration.integer' => 'ماوەی وانەی تاک دەبێت ژمارە بێت',
        'single_lesson_duration.min' => 'ماوەی وانەی تاک دەبێت کەمترینی 1 خولەک بێت',
        'double_lesson_duration.required' => 'تکایە ماوەی وانەی دەمجکراو دیاری بکە',
        'double_lesson_duration.integer' => 'ماوەی وانەی دەمجکراو دەبێت ژمارە بێت',
        'double_lesson_duration.min' => 'ماوەی وانەی دەمجکراو دەبێت کەمترینی 1 خولەک بێت',
        'period_start.required' => 'تکایە کاتی دەستپێکردنی ماوە دیاری بکە',
        'period_start.date' => 'فۆرماتی بەرواری دەستپێکردن هەڵەیە',
        'period_end.required' => 'تکایە کاتی کۆتایی ماوە دیاری بکە',
        'period_end.date' => 'فۆرماتی بەرواری کۆتایی هەڵەیە',
        'period_end.after' => 'کاتی کۆتایی دەبێت لە دوای کاتی دەستپێکردن بێت',
        'allow_rozhana_s1.required' => 'تکایە ڕێگەپێدانی ڕۆژانەی خولی یەکەم دیاری بکە',
        'allow_practically_s1.required' => 'تکایە ڕێگەپێدانی پراکتیکی خولی یەکەم دیاری بکە',
        'allow_theory_s1.required' => 'تکایە ڕێگەپێدانی تیۆری خولی یەکەم دیاری بکە',
        'allow_rozhana_s2.required' => 'تکایە ڕێگەپێدانی ڕۆژانەی خولی دووەم دیاری بکە',
        'allow_practically_s2.required' => 'تکایە ڕێگەپێدانی پراکتیکی خولی دووەم دیاری بکە',
        'allow_theory_s2.required' => 'تکایە ڕێگەپێدانی تیۆری خولی دووەم دیاری بکە',
        'allow_teacher_exam_papers.required' => 'تکایە ڕێگەپێدانی دروستکردنی پرسیاری تاقیکردنەوە دیاری بکە',
        'allow_teacher_exam_papers.boolean' => 'ڕێگەپێدانی دروستکردنی پرسیاری تاقیکردنەوە دەبێت بەڵێ یان نەخێر بێت',
        'allow_student_show_marks.required' => 'تکایە ڕێگەپێدانی نیشاندانی نمرەی خوێندکار دیاری بکە',
        'allow_student_show_marks.boolean' => 'ڕێگەپێدانی نیشاندانی نمرەی خوێندکار دەبێت بەڵێ یان نەخێر بێت',
        'allow_student_show_results.required' => 'تکایە ڕێگەپێدانی نیشاندانی کارتی خوێندکار دیاری بکە',
        'allow_student_show_results.boolean' => 'ڕێگەپێدانی نیشاندانی کارتی خوێندکار دەبێت بەڵێ یان نەخێر بێت',
        'season.required' => 'تکایە هەڵبژاردنی وەرز دیاری بکە',
        'season.in' => 'هەڵبژاردنی وەرز دەبێت یەکەم یان دووەم بێت',
        'feedbackSeason.required' => 'تکایە هەڵبژاردنی وەرزی فیدباک دیاری بکە',
        'feedbackSeason.in' => 'هەڵبژاردنی وەرزی فیدباک دەبێت یەکەم یان دووەم یان کۆتای بێت',
        
    ];
$this->validate($request, $messages);
    $validated = $request->validate([
        'allowed_days' => 'nullable|array',
        'start_hour' => 'required|date_format:H:i',
        'end_hour' => 'required|date_format:H:i',
        'student_login' => 'required|in:0,1',
        'single_lesson_duration' => 'required|integer|min:1',
        'double_lesson_duration' => 'required|integer|min:1',
        'period_start' => 'required|date',
        'period_end' => 'required|date|after:period_start',
        'allow_rozhana_s1' => 'required|boolean',
        'allow_practically_s1' => 'required|boolean',
        'allow_theory_s1' => 'required|boolean',
        'allow_rozhana_s2' => 'required|boolean',
        'allow_practically_s2' => 'required|boolean',
        'allow_theory_s2' => 'required|boolean',
        'allow_teacher_exam_papers' => 'required|boolean',
        'allow_student_show_marks' => 'required|boolean',
        'allow_student_show_results' => 'required|boolean',
        'season' => 'required|in:s1,s2',
        'feedbackSeason' => 'required|in:s1,s2,final',
        'manager' => 'nullable|string|max:255',
        'signature_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    ], $messages);

    // Get or create settings
    $settings = Setting::firstOrCreate([]);

    // Update all fields
    $settings->update([
        'allowed_days' => $validated['allowed_days'] ?? [],
        'start_hour' => $validated['start_hour'],
        'end_hour' => $validated['end_hour'],
        'student_login' => $validated['student_login'],
        'single_lesson_duration' => $validated['single_lesson_duration'],
        'double_lesson_duration' => $validated['double_lesson_duration'],
        'period_start' => $validated['period_start'],
        'period_end' => $validated['period_end'],
        'allow_rozhana_s1' => $validated['allow_rozhana_s1'],
        'allow_practically_s1' => $validated['allow_practically_s1'],
        'allow_theory_s1' => $validated['allow_theory_s1'],
        'allow_rozhana_s2' => $validated['allow_rozhana_s2'],
        'allow_practically_s2' => $validated['allow_practically_s2'],
        'allow_theory_s2' => $validated['allow_theory_s2'],
        'allow_teacher_exam_papers' => $validated['allow_teacher_exam_papers'],
        'allow_student_show_marks' => $validated['allow_student_show_marks'],
        'allow_student_show_results' => $validated['allow_student_show_results'],
        'season' => $validated['season'],
        'feedbackSeason' => $validated['feedbackSeason'],
        'manager' => $validated['manager'] ?? $settings->manager,
    ]);

    if ($request->hasFile('signature_image')) {
        $path = $request->file('signature_image')->store('signatures', 'local');
        $settings->update(['signature_image' => $path]);
    }

    return redirect()->route('admin.settings.index')->with('success', 'ڕێکخستنەکان بە سەرکەوتوویی نوێکرایەوە.');
}

public function getSignature()
{
    $settings = Setting::first();
    if (!$settings || !$settings->signature_image || !\Illuminate\Support\Facades\Storage::disk('local')->exists($settings->signature_image)) {
        abort(404);
    }
    return \Illuminate\Support\Facades\Storage::disk('local')->response($settings->signature_image);
}

}

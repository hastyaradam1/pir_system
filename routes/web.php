<?php

use App\Http\Controllers\TeacherController;
use App\Http\Controllers\TeacherUploadController;
use App\Http\Controllers\TeacherUploadWindowController;
use App\Http\Controllers\TeacherPlanController;


use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\SubjectController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Auth\CustomLoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BordController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpensesTypeController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FutureStageChoiceController;
use App\Http\Controllers\GradeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarkController;
use App\Http\Controllers\RoleAssign;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\Student\StudentsController;
use App\Http\Controllers\StudentBadgeController;
use App\Http\Controllers\StudentBadgeSetupController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentFeePaymentController;
use App\Http\Controllers\StudentFeesController;
use App\Http\Controllers\StudentGraduationController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\RoomAllocationController;
use App\Http\Controllers\ExamAbsenceController;
use App\Http\Controllers\ExamScheduleController;
use App\Http\Controllers\ExamPaperController;
use App\Http\Controllers\StudentFreeFeeController;
use App\Http\Controllers\StudentStatusController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;




// Secret URL for external cron services to trigger daily backup
Route::get('/cron/backup/{token}', function (string $token) {
    if ($token !== config('services.telegram.cron_token')) {
        abort(403);
    }

    if (! \App\Services\TelegramBackupService::isEnabled()) {
        return response()->json(['ok' => false, 'disabled' => true, 'message' => 'Backup is disabled.']);
    }

    $service = app(\App\Services\TelegramBackupService::class);

    try {
        $backup = $service->runDatabaseBackupAndSend();
        return response()->json(['ok' => true, 'file' => $backup['name']]);
    } catch (\Throwable $e) {
        return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
    }
})->middleware('throttle:backup-actions');




Route::get('/', function () {
    return redirect('/login');
})->middleware('throttle:public-pages');

// Auth (guest only)
Route::get('/login', [CustomLoginController::class, 'showLoginForm'])
    ->name('login')
    ->middleware(['guest', 'throttle:public-pages']);

Route::post('/login', [CustomLoginController::class, 'login'])
    ->name('login.custom')
    ->middleware(['guest', 'throttle:login-one-field']);

// Auth (must be logged in)
// Keep ONE logout route only (do not duplicate)
Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/login');
})->name('logout')->middleware(['auth', 'throttle:auth-pages']);

// Common pages (auth)
Route::middleware(['auth', 'throttle:auth-pages'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/settings/signature', [SettingsController::class, 'getSignature'])->name('settings.signature');

    Route::get('/profile', [HomeController::class, 'profile'])->name('profile');
    Route::get('/profile/edit', [HomeController::class, 'profileEdit'])->name('profile.edit');
    Route::put('/profile/update', [HomeController::class, 'profileUpdate'])->name('profile.update');

    // Department filter route (store selected department in session)
    Route::post('/set-department', function (\Illuminate\Http\Request $request) {
        $departmentId = $request->input('department_id');
        if ($departmentId === '' || $departmentId === null) {
            $request->session()->put('selected_department_id', null);
        } else {
            $request->session()->put('selected_department_id', (int) $departmentId);
        }
        return redirect()->back();
    })->name('set.department');
});

Route::group(['middleware' => ['auth', 'role:SuperAdmin']], function () {
    Route::prefix('admin')->group(function () {
        // Feedback Main Routes
        Route::get('feedback/index', [FeedbackController::class, 'index'])
            ->name('admin.feedback.index');

        Route::get('feedback/subject/{subjectId}', [FeedbackController::class, 'showSubjectFeedback'])
            ->name('admin.feedback.subject');

        // Questions Management Routes
        Route::get('feedback/questions', [FeedbackController::class, 'indexQuestions'])
            ->name('feedback.indexQuestions');

        Route::get('feedback/questions/create', [FeedbackController::class, 'createQuestion'])
            ->name('feedback.createQuestion');

        Route::post('feedback/questions', [FeedbackController::class, 'storeQuestion'])
            ->name('feedback.storeQuestion');

        Route::put('feedback/questions/{questionId}', [FeedbackController::class, 'updateQuestion'])
            ->name('feedback.updateQuestion');

        Route::post('feedback/questions/{questionId}/toggle', [FeedbackController::class, 'toggleQuestionStatus'])
            ->name('feedback.toggleQuestion');

        Route::delete('feedback/questions/{questionId}', [FeedbackController::class, 'deleteQuestion'])
            ->name('feedback.deleteQuestion');
    });
});


// All authorized roles can access, but with different permissions
Route::middleware(['auth', 'role:SuperAdmin|Admin|Accountant|Library'])->prefix('admin')->group(function () {
    Route::get('student-status', [StudentStatusController::class, 'index'])->name('student.status');

    Route::middleware(['role:SuperAdmin|Admin'])->group(function () {
        Route::post('student-status/{studentId}/toggle', [StudentStatusController::class, 'toggleStatus'])->name('student-status.toggle');
        Route::post('student-status/bulk-toggle', [StudentStatusController::class, 'bulkToggle'])->name('student-status.bulk-toggle');
        Route::post('student-status/update-all', [StudentStatusController::class, 'updateAll'])->name('student-status.update-all');
    });

    Route::post('student-status/toggle-all', [StudentStatusController::class, 'toggleAll'])->name('student-status.toggle-all');

    Route::middleware(['role:Library'])->group(function () {
        Route::post('student-status/{studentId}/toggle-library', [StudentStatusController::class, 'toggleLibraryOnly'])->name('student-status.toggle-library');
    });

    Route::middleware(['role:Accountant'])->group(function () {
        Route::post('student-status/{studentId}/toggle-accounting', [StudentStatusController::class, 'toggleAccountingOnly'])->name('student-status.toggle-accounting');
    });
});


Route::group(['middleware' => ['auth', 'role:Admin|SuperAdmin|Accountant']], function () {
    Route::get('/admin/teacher-uploads/report', [TeacherUploadWindowController::class, 'report'])
        ->name('admin.teacher-uploads.report');
});

Route::group(['middleware' => ['auth', 'role:Admin|SuperAdmin']], function () {

    Route::get('/admin/backups', [BackupController::class, 'index'])
        ->name('backups.index');
    Route::get('/admin/backups/blade', [BackupController::class, 'blade'])
        ->name('backups.index.blade');
    Route::get('/admin/backups/progress', [BackupController::class, 'progress'])
        ->name('backups.progress');
    // Prevent MethodNotAllowed exceptions when someone opens the POST endpoint in browser
    Route::get('/admin/backups/telegram/run', function () {
        return redirect()
            ->route('backups.index')
            ->with('error', 'ئەم ڕێگایە تەنها بۆ POST ـە. تکایە لەسەر دوگمەی "باکئەپ" کلیک بکە.');
    })->name('backups.telegram.run.get');
    Route::post('/admin/backups/telegram/run', [BackupController::class, 'runTelegramBackup'])
        ->middleware('throttle:backup-actions')
        ->name('backups.telegram.run');
    Route::post('/admin/backups/toggle', [BackupController::class, 'toggle'])
        ->name('backups.toggle');
    Route::get('/admin/backups/download', [BackupController::class, 'download'])
        ->name('backups.download');
    Route::delete('/admin/backups/delete', [BackupController::class, 'destroy'])
        ->name('backups.destroy');

    Route::get('/admin/future-stage-choices', [FutureStageChoiceController::class, 'adminIndex'])
        ->name('admin.future-stage-choices.index');
    Route::get('/admin/future-stage-choices/export', [FutureStageChoiceController::class, 'export'])
        ->name('admin.future-stage-choices.export');
    Route::post('/admin/future-stage-choices/set-deadline', [FutureStageChoiceController::class, 'setDeadline'])
        ->name('admin.future-stage-choices.set-deadline');

    Route::get('/admin/teacher-uploads', [TeacherUploadController::class, 'adminIndex'])
        ->name('admin.teacher-uploads.index');
    Route::get('/admin/teacher-uploads/missing', [TeacherUploadWindowController::class, 'missing'])
        ->name('admin.teacher-uploads.missing');
    Route::get('/admin/teacher-uploads/download-zip', [TeacherUploadController::class, 'adminDownloadZip'])
        ->name('admin.teacher-uploads.download-zip');
    Route::get('/admin/teacher-uploads/{upload}/download', [TeacherUploadController::class, 'adminDownload'])
        ->name('admin.teacher-uploads.download');
    Route::delete('/admin/teacher-uploads/{upload}', [TeacherUploadController::class, 'adminDestroy'])
        ->name('admin.teacher-uploads.destroy');

    Route::get('/admin/teacher-upload-windows', [TeacherUploadWindowController::class, 'index'])
        ->name('admin.teacher-upload-windows.index');
    Route::post('/admin/teacher-upload-windows', [TeacherUploadWindowController::class, 'store'])
        ->name('admin.teacher-upload-windows.store');
    Route::put('/admin/teacher-upload-windows/{window}', [TeacherUploadWindowController::class, 'update'])
        ->name('admin.teacher-upload-windows.update');
    Route::delete('/admin/teacher-upload-windows/{window}', [TeacherUploadWindowController::class, 'destroy'])
        ->name('admin.teacher-upload-windows.destroy');
    Route::post('/admin/teacher-upload-windows/{window}/toggle', [TeacherUploadWindowController::class, 'toggle'])
        ->name('admin.teacher-upload-windows.toggle');

    Route::get('/roles-permissions', [RolePermissionController::class, 'roles'])->name('roles-permissions');
    Route::get('/role-create', [RolePermissionController::class, 'createRole'])->name('role.create');
    Route::post('/role-store', [RolePermissionController::class, 'storeRole'])->name('role.store');
    Route::get('/role-edit/{id}', [RolePermissionController::class, 'editRole'])->name('role.edit');
    Route::put('/role-update/{id}', [RolePermissionController::class, 'updateRole'])->name('role.update');
    Route::delete('/role-destroy/{id}', [RolePermissionController::class, 'destroyRole'])->name('role.destroy');



    Route::get('/permission-create', [RolePermissionController::class, 'createPermission'])->name('permission.create');
    Route::post('/permission-store', [RolePermissionController::class, 'storePermission'])->name('permission.store');
    Route::get('/permission-edit/{id}', [RolePermissionController::class, 'editPermission'])->name('permission.edit');
    Route::put('/permission-update/{id}', [RolePermissionController::class, 'updatePermission'])->name('permission.update');
    Route::delete('/permission-destroy/{id}', [RolePermissionController::class, 'destroyPermission'])->name('permission.destroy');



    Route::get('assign-subject-to-class/{id}', [GradeController::class, 'assignSubject'])->name('class.assign.subject');
    Route::post('assign-subject-to-class/{id}', [GradeController::class, 'storeAssignedSubject'])->name('store.class.assign.subject');



    Route::prefix('admin')->name('admin.marks.')->group(function () {
        Route::get('/subjects/marks', [MarkController::class, 'admin_subjects_marks'])->name('subjects_marks');
        Route::get('/subjects/{subject}/marks/index', [MarkController::class, 'admin_index'])->name('index');
        Route::get('/subjects/{subject}/marks/create', [MarkController::class, 'admin_create'])->name('create');
        Route::post('/subjects/{subject}/marks/bulk-store', [MarkController::class, 'admin_storeBulk'])->name('store_bulk');
        Route::get('/subjects/{subject}/marks/excel', [MarkController::class, 'admin_excel'])->name('export');
        Route::get('/subjects/{subject}/marks/pdf', [MarkController::class, 'exportPdf'])->name('pdf');
        Route::get('/subjects/marks/zero', [MarkController::class, 'subjects_marks_zero'])->name('subjects_marks_zero');
    });

    Route::prefix('admin/fail-subjects')->name('admin.fail_subjects.')->group(function () {
        Route::get('/', [\App\Http\Controllers\FailSubjectMarkController::class, 'index'])->name('index');
        Route::get('/assign', [\App\Http\Controllers\FailSubjectMarkController::class, 'assign'])->name('assign');
        Route::post('/assign', [\App\Http\Controllers\FailSubjectMarkController::class, 'storeAssign'])->name('store_assign');
        Route::get('/add-marks', [\App\Http\Controllers\FailSubjectMarkController::class, 'addMarks'])->name('add_marks');
        Route::post('/store-marks', [\App\Http\Controllers\FailSubjectMarkController::class, 'storeMarks'])->name('store_marks');
        Route::get('/print', [\App\Http\Controllers\FailSubjectMarkController::class, 'print'])->name('print');
    });

    Route::get('/bord', [BordController::class, 'index'])->name('bord.index');
    Route::get('/bord/reports', [BordController::class, 'report'])->name('bord.report');
    Route::get('/bord/reports/print', [BordController::class, 'reportPrint'])->name('bord.report.print');

    Route::get('/bord/first-trial', [BordController::class, 'firstTrialBord'])->name('bord.first.trial');
    Route::get('/bord/first-trial/edit', [BordController::class, 'firstTrialBordEdit'])->name('bord.first.trial.edit');
    Route::get('/bord/mark-work', [BordController::class, 'markWork'])->name('bord.mark.work');
    Route::get('/bord/mark-work/print', [BordController::class, 'markWorkPrint'])->name('bord.mark.work.print');
    Route::post('/bord/update-mark', [BordController::class, 'updateMark'])->name('bord.update.mark');
    Route::post('/bord/recalculate-all', [BordController::class, 'recalculateAll'])->name('bord.recalculate.all');
    Route::post('/bord/update-note', [BordController::class, 'updateBordNote'])->name('bord.update.note');
    Route::get('/bord/first-trial/print', [BordController::class, 'firstTrialBordPrint'])->name('bord.first.trial.print');
    Route::get('/bord/first-trial-edit/print', [BordController::class, 'firstTrialEditBordPrint'])->name('bord.first.trial.edit.print');

    Route::get('/bord/second-trial', [BordController::class, 'secondTrialBord'])->name('bord.second.trial');
    Route::get('/bord/second-trial/edit', [BordController::class, 'secondTrialBordEdit'])->name('bord.second.trial.edit');
    Route::post('/bord/recalculate-all-second', [BordController::class, 'recalculateAllSecondTrial'])->name('bord.recalculate.all.second');
    Route::post('/bord/update-note-second', [BordController::class, 'updateBordNoteSecondTrial'])->name('bord.update.note.second');
    Route::get('/bord/second-trial/print', [BordController::class, 'secondTrialBordPrint'])->name('bord.second.trial.print');
    Route::get('/bord/second-trial-edit/print', [BordController::class, 'secondTrialEditBordPrint'])->name('bord.second.trial.edit.print');

    Route::get('/bord/student/permissions', [BordController::class, 'manageResultPermissions'])->name('student.manage.permissions');
    Route::post('/bord/permissions/update', [BordController::class, 'updatePermission'])->name('student.update.permission');
    Route::get('bord/student/mange/print', [BordController::class, 'studentMangePrint'])->name('student.manage.print');


    Route::get('admin/students/results', [StudentsController::class, 'adminResults'])
        ->name('admin.students.results');


    Route::resource('assignrole', RoleAssign::class);
    Route::resource('classes', GradeController::class);
    Route::get('/teacher/manage', [TeacherController::class, 'manage'])->name('teacher.manage');
    Route::post('/teacher/{teacher}/toggle-login', [TeacherController::class, 'toggleLogin'])->name('teacher.toggle-login');
    Route::post('/teacher/bulk-toggle-login', [TeacherController::class, 'bulkToggleLogin'])->name('teacher.bulk-toggle-login');
    Route::resource('teacher', TeacherController::class);
    Route::resource('subject', SubjectController::class);
    Route::resource('department', DepartmentController::class);
    Route::get('student/trashed/index', [StudentController::class, 'trashed'])->name('student.trashed');
    Route::get('student/{id}/check-restore', [StudentController::class, 'checkRestore'])->name('student.check-restore');
    Route::post('student/{id}/restore', [StudentController::class, 'restore'])->name('student.restore');
    Route::resource('student', StudentController::class);
    Route::put('student/{student}/group', [StudentController::class, 'updateGroup'])->name('student.update-group');
    Route::put('student/{student}/serial', [StudentController::class, 'updateSerial'])->name('student.update-serial');
    Route::get('classes/students/sort/{id}', [GradeController::class, 'studentsSort'])->name('classes.students.sort');
    Route::post('classes/students/sort/{id}', [GradeController::class, 'updateStudentSort'])->name('classes.students.sort.update');


    Route::delete('/student/big-destroy/{student}', [StudentController::class, 'bigDestroy'])
        ->name('student.big.destroy');

    Route::get('/students/search', [StudentController::class, 'search'])->name('students.search');
    Route::get('/student-badges', [StudentBadgeController::class, 'index'])->name('admin.student-badges.index');
    Route::post('/student-badges/required-stages', [StudentBadgeController::class, 'updateRequiredStages'])->name('admin.student-badges.update-required-stages');
    Route::get('/student-badges/print', [StudentBadgeController::class, 'print'])->name('admin.student-badges.print');
    Route::post('/student-badges/{student}/info', [StudentBadgeController::class, 'updateInfo'])->name('admin.student-badges.update-info');
    Route::delete('/student-badges/{student}/photo', [StudentBadgeController::class, 'deletePhoto'])->name('admin.student-badges.delete-photo');

    Route::get('/student/export/download', [StudentController::class, 'export'])->name('student.export');
    Route::get('/student_transfer', [StudentController::class, 'transfer'])->name('student.transfer');
    Route::post('/student/transfer', [StudentController::class, 'transferUpdate'])->name('student.transfer.update');
    Route::get('/students/import/template', [StudentController::class, 'downloadTemplate'])->name('students.import.template');
    Route::post('/students/import', [StudentController::class, 'import'])->name('students.import');
    Route::get('/students/graduation/import/template', [StudentsController::class, 'downloadTemplate'])->name('student_graduation.import.template');
    Route::post('/students/graduation/import', [StudentsController::class, 'import'])->name('student_graduation.import');
    Route::get('/student/report/export-excel', [AttendanceController::class, 'exportStudentReportExcel'])
        ->name('student.report.export.excel');


    Route::get('/admin/subject/{subject}/attendance-report', [SubjectController::class, 'print'])
        ->name('admin.subject.attendance.report');

    Route::get('/admin/quizzes/report', [QuizController::class, 'report'])->name('admin.quizzes.report');
    Route::get('/admin/quizzes/report/print', [QuizController::class, 'printReport'])->name('admin.quizzes.report.print');

    Route::get('/admin/subjects/{subject}/quizzes', [QuizController::class, 'adminIndex'])->name('admin.subject.quizzes');
    Route::get('/admin/subjects/{subject}/quizzes/pdf', [QuizController::class, 'adminExportPdf'])
        ->name('admin.subject.quizzes.pdf');

    Route::get('/admin/attendance/teacher/show', [AttendanceController::class, 'teacherReport'])->name('admin.attendance.teacher.show');
    Route::post('/admin/attendance/teacher/timetable', [AttendanceController::class, 'updateTimetableImage'])->name('admin.attendance.teacher.timetable.update');
    Route::delete('/admin/attendance/teacher/timetable', [AttendanceController::class, 'destroyTimetableImage'])->name('admin.attendance.teacher.timetable.destroy');

    // Settings management
    Route::get('/admin/settings', [SettingsController::class, 'index'])->name('admin.settings.index');
    Route::put('/admin/settings', [SettingsController::class, 'update'])->name('admin.settings.update');





    Route::prefix('room-allocation')->name('room-allocation.')->group(function () {
    Route::get('/', [RoomAllocationController::class, 'index'])->name('index');
    Route::post('/allocate', [RoomAllocationController::class, 'allocate'])->name('allocate');
    Route::get('/show', [RoomAllocationController::class, 'show'])->name('show');
    Route::get('/print', [RoomAllocationController::class, 'print'])->name('print');
    Route::post('/create-room', [RoomAllocationController::class, 'createRoom'])->name('create-room');
    Route::delete('/clear', [RoomAllocationController::class, 'clear'])->name('clear');
    Route::post('/clear-rooms', [RoomAllocationController::class, 'clearRooms'])->name('clear-rooms');
    Route::get('/available-students', [RoomAllocationController::class, 'availableStudents'])->name('available-students');
    Route::post('/assign-card', [RoomAllocationController::class, 'assignCard'])->name('assign-card');
    Route::post('/remove-card', [RoomAllocationController::class, 'removeCard'])->name('remove-card');
    Route::post('/move-card', [RoomAllocationController::class, 'moveCard'])->name('move-card');
    Route::post('/move-row', [RoomAllocationController::class, 'moveRow'])->name('move-row');
    Route::post('/move-column', [RoomAllocationController::class, 'moveColumn'])->name('move-column');
    Route::put('/update-room/{id}', [RoomAllocationController::class, 'updateRoom'])->name('update-room');
    Route::delete('/delete-room/{id}', [RoomAllocationController::class, 'destroyRoom'])->name('delete-room');
        

     });

    Route::prefix('exam-schedule')->name('exam-schedule.')->group(function () {
        Route::get('/', [ExamScheduleController::class, 'index'])->name('index');
        Route::post('/generate', [ExamScheduleController::class, 'generate'])->name('generate');
        Route::post('/proctoring/generate', [ExamScheduleController::class, 'generateProctoring'])->name('proctoring.generate');
        Route::post('/', [ExamScheduleController::class, 'store'])->name('store');
        Route::put('/{examSchedule}', [ExamScheduleController::class, 'update'])->name('update');
        Route::delete('/{examSchedule}', [ExamScheduleController::class, 'destroy'])->name('destroy');
        Route::get('/{examSchedule}/print', [ExamScheduleController::class, 'print'])->name('print');
        Route::get('/{examSchedule}/word', [ExamScheduleController::class, 'exportWord'])->name('word');
        Route::get('/{examSchedule}/proctoring/print', [ExamScheduleController::class, 'printProctoring'])->name('proctoring.print');
        Route::get('/{examSchedule}/proctoring/word', [ExamScheduleController::class, 'exportProctoringWord'])->name('proctoring.word');
        Route::get('/{examSchedule}/booklet-log/print', [ExamScheduleController::class, 'printBookletLog'])->name('booklet-log.print');
        Route::get('/{examSchedule}/booklet-log/word', [ExamScheduleController::class, 'exportBookletLogWord'])->name('booklet-log.word');
        Route::get('/{examSchedule}/teacher-booklet-log/print', [ExamScheduleController::class, 'printTeacherBookletLog'])->name('teacher-booklet-log.print');
        Route::get('/{examSchedule}/teacher-booklet-log/word', [ExamScheduleController::class, 'exportTeacherBookletLogWord'])->name('teacher-booklet-log.word');
        Route::get('/{examSchedule}/sector-absence-log/print', [ExamScheduleController::class, 'printSectorAbsenceLog'])->name('sector-absence-log.print');
        Route::get('/{examSchedule}/sector-absence-log/word', [ExamScheduleController::class, 'exportSectorAbsenceLogWord'])->name('sector-absence-log.word');
        Route::get('/{examSchedule}/student-absence-log/print', [ExamScheduleController::class, 'printStudentAbsenceLog'])->name('student-absence-log.print');
        Route::get('/{examSchedule}/student-absence-log/word', [ExamScheduleController::class, 'exportStudentAbsenceLogWord'])->name('student-absence-log.word');
        Route::get('/{examSchedule}/sector-covers/print', [ExamScheduleController::class, 'printSectorCovers'])->name('sector-covers.print');
        Route::get('/{examSchedule}/sector-covers/word', [ExamScheduleController::class, 'exportSectorCoversWord'])->name('sector-covers.word');
        Route::get('/{examSchedule}/envelope-covers/print', [ExamScheduleController::class, 'printEnvelopeCovers'])->name('envelope-covers.print');
        Route::get('/{examSchedule}/envelope-covers/word', [ExamScheduleController::class, 'exportEnvelopeCoversWord'])->name('envelope-covers.word');
    });
});
Route::group(['middleware' => ['auth', 'role:|SuperAdmin|Admin|Administration']], function () {
    Route::prefix('exam-absence')->name('exam-absence.')->group(function () {
        Route::get('/', [ExamAbsenceController::class, 'index'])->name('index');
        Route::post('/toggle', [ExamAbsenceController::class, 'toggle'])->name('toggle');
        Route::post('/save', [ExamAbsenceController::class, 'save'])->name('save');
        Route::delete('/{examStudentAbsence}', [ExamAbsenceController::class, 'destroy'])->name('destroy');
        Route::get('/print', [ExamAbsenceController::class, 'print'])->name('print');
    });

    Route::get('admin/attendance', [AttendanceController::class, 'adminIndex'])->name('admin.attendance.index');
    Route::get('admin/attendance/{id}/edit', [AttendanceController::class, 'adminEdit'])->name('admin.attendance.edit');
    Route::put('admin/attendance/{id}', [AttendanceController::class, 'adminUpdate'])->name('admin.attendance.update');
    Route::delete('admin/attendance/{id}', [AttendanceController::class, 'adminDestroy'])->name('admin.attendance.destroy');

    Route::get('/admin/attendance/print', [AttendanceController::class, 'adminDownloadPrint'])->name('admin.attendance.print');

    Route::get('admin/student/report', [AttendanceController::class, 'studentReport'])->name('admin.student.report');
    Route::post('/admin/student/report/update', [AttendanceController::class, 'updateStudentReports'])
    ->name('admin.student.report.update');

    Route::get('/admin/student/report/export', [AttendanceController::class, 'exportStudentReport'])->name('admin.student.report.export');
    Route::get('admin/present', [PermissionController::class, 'presentIndex'])->name('admin.present.index');
    Route::get('/admin/present/create', [PermissionController::class, 'presentCreate'])->name('admin.present.create');
    Route::post('/admin/present/store', [PermissionController::class, 'presentStore'])->name('admin.present.store');
    Route::get('/admin/present/{id}/edit', [PermissionController::class, 'presentEdit'])->name('admin.present.edit');
    Route::put('/admin/present/{id}/update', [PermissionController::class, 'presentUpdate'])->name('admin.present.update');
    Route::delete('/admin/present/{id}/destory', [PermissionController::class, 'presentDestroy'])->name('admin.present.destroy');
});




Route::group(['middleware' => ['auth', 'role:Teacher']], function () {
    Route::get('/teacher/plans/show', [TeacherPlanController::class, 'index'])->name('teacher.plans.index');
    Route::put('/teacher/plans/{id}', [TeacherPlanController::class, 'update'])->name('teacher.plans.update');
    Route::delete('/teacher/plans/{id}', [TeacherPlanController::class, 'destroy'])->name('teacher.plans.destroy');

    Route::get('/teacher/uploads/index', [TeacherUploadController::class, 'index'])->name('teacher.uploads.index');
    Route::post('/teacher/uploads/store', [TeacherUploadController::class, 'store'])->name('teacher.uploads.store');
    Route::get('/teacher/uploads/{upload}/download', [TeacherUploadController::class, 'download'])->name('teacher.uploads.download');
    Route::delete('/teacher/uploads/{upload}', [TeacherUploadController::class, 'destroy'])->name('teacher.uploads.destroy');

    Route::get('/teacher/subjects/{subject}/attendance', [AttendanceController::class, 'index'])->name('teacher.subject.attendance');
    Route::get('/teacher/subjects/{subject}/attendance/create', [AttendanceController::class, 'create'])->name('teacher.subject.attendance.create');
    Route::post('/teacher/subjects/{subject}/attendance', [AttendanceController::class, 'store'])->name('teacher.subject.attendance.store');

    Route::get('/teacher/joint-attendance/create', [AttendanceController::class, 'createJoint'])->name('teacher.joint.attendance.create');
    Route::post('/teacher/joint-attendance', [AttendanceController::class, 'storeJoint'])->name('teacher.joint.attendance.store');

    Route::get('/teacher/joint-quizzes/create', [QuizController::class, 'createJoint'])->name('teacher.joint.quizzes.create');
    Route::post('/teacher/joint-quizzes', [QuizController::class, 'storeJoint'])->name('teacher.joint.quizzes.store');


    Route::get('/teacher/subjects/{subject}/quizzes', [QuizController::class, 'index'])->name('teacher.subject.quizzes');

    // Teacher Exam Papers (Theory & Practical)
    Route::prefix('/teacher/subjects/{subject}/exam-papers')->name('teacher.subject.exam-papers.')->group(function () {
        Route::get('/', [ExamPaperController::class, 'index'])->name('index');
        Route::get('/create', [ExamPaperController::class, 'create'])->name('create');
        Route::post('/', [ExamPaperController::class, 'store'])->name('store');
        Route::post('/copy-from-subject', [ExamPaperController::class, 'copyFromSubject'])->name('copy-from-subject');
        Route::post('/upload-image', [ExamPaperController::class, 'uploadImage'])->name('upload-image');
        Route::get('/{examPaper}/edit', [ExamPaperController::class, 'edit'])->name('edit');
        Route::put('/{examPaper}', [ExamPaperController::class, 'update'])->name('update');
        Route::post('/{examPaper}/duplicate', [ExamPaperController::class, 'duplicate'])->name('duplicate');
        Route::delete('/{examPaper}', [ExamPaperController::class, 'destroy'])->name('destroy');
        Route::get('/{examPaper}/print', [ExamPaperController::class, 'print'])->name('print');
        Route::get('/{examPaper}/word', [ExamPaperController::class, 'exportWord'])->name('word');
    });
    Route::get('/teacher/subjects/{subject}/quizzes/create', [QuizController::class, 'create'])->name('teacher.subject.quizzes.create');
    Route::post('/teacher/subjects/{subject}/quizzes', [QuizController::class, 'store'])->name('teacher.subject.quizzes.store');
    Route::get('/teacher/subjects/{subject}/quizzes/{quiz}/edit', [QuizController::class, 'edit'])->name('teacher.subject.quizzes.edit');
    Route::put('/teacher/subjects/{subject}/quizzes/{quiz}', [QuizController::class, 'update'])->name('teacher.subject.quizzes.update');
    Route::get('/teacher/subjects/{subject}/quizzes/show', [QuizController::class, 'show'])->name('teacher.subject.quizzes.show');
    Route::delete('/teacher/subjects/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('teacher.subject.quizzes.destroy');
    Route::get('/teacher/subjects/{subject}/quizzes/pdf', [QuizController::class, 'exportPdf'])
        ->name('teacher.subject.quizzes.pdf');
    Route::get('/teacher/subjects/{subject}/quizzes/export', [QuizController::class, 'export'])
        ->name('teacher.subject.quizzes.export');


    Route::put('/teacher/subjects/quizzes/marks/{mark}', [QuizController::class, 'updateMark'])->name('teacher.subject.marks.update');
    Route::delete('/teacher/subjects/quizzes/marks/{mark}', [QuizController::class, 'destroyMark'])->name('teacher.subject.marks.destroy');



    Route::get('/teacher/subject/attendance/{id}/edit', [AttendanceController::class, 'edit'])->name('teacher.subject.attendance.edit');
    Route::put('/teacher/subject/attendance/{id}', [AttendanceController::class, 'update'])->name('teacher.subject.attendance.update');
    Route::delete('/teacher/subject/attendance/{id}', [AttendanceController::class, 'destroy'])->name('teacher.subject.attendance.destroy');

    Route::get('attendance/download/{subjectId}', [AttendanceController::class, 'downloadPrint'])->name('attendance.download');

    Route::get('/teacher/subject/{subject}/attendance-report', [AttendanceController::class, 'show'])
        ->name('teacher.subject.attendance.show');
    Route::get('/teacher/subject/{subject}/attendance-report/print', [AttendanceController::class, 't_attendanceReport'])
        ->name('teacher.subject.attendance.report.print');




    Route::prefix('marks')->name('marks.')->group(function () {
        Route::get('/', [MarkController::class, 'index'])->name('index');
        Route::get('/create', [MarkController::class, 'create'])->name('create');
        Route::post('/bulk-store', [MarkController::class, 'storeBulk'])->name('store_bulk');
        Route::get('/excel', [MarkController::class, 'excel'])->name('export');
    });
});



// Private storage media routes (served from storage/app/private, not public/)
Route::middleware(['auth'])->group(function () {
    Route::get('/student-badges/{student}/photo-file', [StudentBadgeController::class, 'showPhoto'])
        ->name('student-badges.photo.show');
    Route::get('/exam-papers/media/{subject}/{filename}', [ExamPaperController::class, 'showImage'])
        ->middleware('role:SuperAdmin|Admin|Teacher')
        ->name('exam-papers.media.show');
});

// Student pages
Route::middleware(['auth', 'role:Student', 'throttle:student-pages'])->group(function () {
    Route::get('/student/badge/setup', [StudentBadgeSetupController::class, 'show'])
        ->name('student.badge-setup.show');
    Route::post('/student/badge/setup', [StudentBadgeSetupController::class, 'store'])
        ->name('student.badge-setup.store');

    Route::get('/student/subjects/attendance', [StudentsController::class, 'subjects'])
        ->name('student.subjects');

    Route::get('/student/subject/{subject}/attendance-report', [StudentsController::class, 's_attendanceReport'])
        ->name('student.subject.attendance.report');

    Route::get('/student/fees/report', [StudentsController::class, 'fees'])
        ->name('student.fees');

    Route::get('/student/subject/{subject}/quizzes', [StudentsController::class, 'quizzes'])
        ->name('student.subject.quizzes');

    Route::get('/student/subjects/marks', [StudentsController::class, 'marks'])
        ->name('student.marks');

    Route::get('/student/final/result', [StudentsController::class, 'result'])
        ->name('student.result');

    Route::get('/student/feedback/index', [FeedbackController::class, 'studentIndex'])
        ->name('student.feedback');

    Route::get('/student/feedback/create/{subject}', [FeedbackController::class, 'feedbackCreate'])
        ->name('student.feedback.create');

    Route::post('/student/feedback/store/{subject}', [FeedbackController::class, 'feedbackStore'])
        ->middleware('throttle:student-feedback')
        ->name('student.feedback.store');

    Route::get('/student/third/future-stage', [FutureStageChoiceController::class, 'create'])
        ->name('student.future-stage.create');
    Route::post('/student/third/future-stage', [FutureStageChoiceController::class, 'store'])
        ->name('student.future-stage.store');
});

Route::group(['middleware' => ['auth', 'role:Accountant|SuperAdmin']], function () {
    Route::resource('student_fees', StudentFeesController::class);
    Route::resource('student_fees_payment', StudentFeePaymentController::class)
    ->except(['show']);

    Route::get('student_fees/trashed/index', [StudentFeesController::class, 'trashed'])->name('student_fees.trashed');
    Route::post('student_fees/{id}/restore', [StudentFeesController::class, 'restore'])->name('student_fees.restore');
    Route::put('student_fees/student/{student}/phone', [StudentFeesController::class, 'updatePhone'])->name('student_fees.update_phone');
  Route::get('student_fees_payment/trashed', [StudentFeePaymentController::class, 'trashed'])
    ->name('student_fees_payment.trashed');
Route::post('student_fees_payment/{id}/restore', [StudentFeePaymentController::class, 'restore'])
    ->name('student_fees_payment.restore');
    Route::resource('student_graduations', StudentGraduationController::class);
    Route::get('/student_free_fees/print', [StudentFreeFeeController::class, 'print'])->name('student_free_fees.print');
    Route::resource('student_free_fees', StudentFreeFeeController::class);

    Route::get('/student_graduations_report/print', [DownloadController::class, 'graduationPrint'])->name('student_graduations.print');
    Route::get('/student_fees_report/print', [DownloadController::class, 'feesPrint'])->name('student_fees.print_all');
    ;
    Route::get('/student_fees/print/{id}', [DownloadController::class, 'studentFeePrint'])->name('student_fees.print');
    Route::put('/student_graduations/{id}/payments', [StudentGraduationController::class, 'updatePayment'])->name('student_graduations.payment.update');
    Route::get('/student_graduations_payment/{graduation}/print', [DownloadController::class, 'graduationPaymentPrint'])->name('student_graduations.payment.print');
    Route::resource('expenses', ExpenseController::class);
    Route::post('/expenses-types', [ExpensesTypeController::class, 'storeExpenseType'])->name('expenses.types.store');
    Route::put('/expenses-types/{id}', [ExpensesTypeController::class, 'updateExpenseType'])->name('expenses.types.update');
    Route::delete('/expenses-types/{id}', [ExpensesTypeController::class, 'destroyExpenseType'])->name('expenses.types.destroy');
    Route::get('/expenses_print', [DownloadController::class, 'printExpenses'])->name('expenses.print');
});


Route::fallback(function () {
    return redirect('/');
});
<?php

use App\Http\Controllers\Core\AttendanceController as CoreAttendanceController;
use App\Http\Controllers\Std\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Core\AttendanceScheduleController;
use App\Http\Controllers\Core\SpecialScheduleController;
use App\Http\Controllers\Core\AttendanceAutomaticController;
use App\Http\Controllers\Core\DivisionController;
use App\Http\Controllers\Edu\AchievementCategoryController;
use App\Http\Controllers\Edu\AchievementSeverityController;
use App\Http\Controllers\Std\ClassesController;
use App\Http\Controllers\LembagaSekolahController;
use App\Http\Controllers\Sys\RolesController;
use App\Http\Controllers\Sys\BoardingController;
use App\Http\Controllers\Std\StudentController;
use App\Http\Controllers\Std\StudentImportController;
use App\Http\Controllers\Edu\PersonnelController;
use App\Http\Controllers\Edu\RecordStudentAchievementController;
use App\Http\Controllers\Edu\RecordStudentViolationController;
use App\Http\Controllers\Edu\SubjectController;
use App\Http\Controllers\Edu\SessionTimeController;
use App\Http\Controllers\Edu\ScheduleController;
use App\Http\Controllers\Edu\TeacherJournalController;
use App\Http\Controllers\GoogleDriveController;
use App\Http\Controllers\Sys\UsersController;
use App\Http\Controllers\Portal\AlumniStoryController;
use App\Http\Controllers\Portal\DisplayController;
use App\Http\Controllers\Portal\MenuController;
use App\Http\Controllers\Portal\NewsController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\SectionController;
use App\Http\Controllers\Portal\SocialMediaController;
use App\Http\Controllers\Portal\TagController;
use App\Http\Controllers\Edu\ViolationSeverityController;
use App\Http\Controllers\Edu\ViolationCategoryController;
use App\Http\Controllers\Edu\SpRuleController;
use App\Http\Controllers\Edu\StudentAchievementController;
use App\Http\Controllers\Edu\StudentViolationController;
use App\Http\Controllers\Edu\StudentSpLetterController;
use App\Http\Controllers\Edu\StudentCounselingMinuteController;
use App\Http\Controllers\Ppdb\JurusanController;
use App\Http\Controllers\Ppdb\ApplicantController;
use App\Http\Controllers\Ppdb\RegistrationDocumentController;
use App\Http\Controllers\Ppdb\RegistrationScheduleController;
use App\Http\Controllers\Ppdb\SettingController;
use App\Http\Controllers\Sys\AcademicYearController;
use App\Http\Controllers\Sys\SemesterController;
use App\Http\Controllers\Sys\AcademicCalendarController;
use App\Http\Controllers\Sys\PermissionController;
use App\Http\Controllers\Sys\SchoolInstitutionController;
use Illuminate\Support\Facades\Route;



// Auth::routes();
Route::get('dapuradmin/login', [LoginController::class, 'login'])->name('login');
Route::post('dapuradmin/login', [LoginController::class, 'authenticate'])->name('login.post');
// Google Drive: hanya Super Admin yang sudah login (sebelumnya terbuka untuk umum, sehingga siapa pun bisa
// menghubungkan Drive ke akun Google miliknya). URL tetap sama agar redirect URI di Google Cloud tidak berubah.
Route::middleware(['auth', \App\Http\Middleware\SuperAdminOnly::class])->prefix('google')->group(function () {
    Route::get('login', [GoogleDriveController::class, 'login']);
    Route::get('callback', [GoogleDriveController::class, 'callback']);
    Route::get('test', function (\App\Services\GoogleDriveService $google) {

        $file = storage_path('app/public/avatar/user.png');

        if (!file_exists($file)) {
            return 'File tidak ditemukan';
        }

        $folderId = $google->getOrCreatePath('assets/avatar');

        $upload = $google->uploadFromStorage(
            $file,
            'user.png',
            $folderId
        );

        return response()->json($upload);
    });
    Route::get('status', fn (\App\Services\GoogleDriveService $google) => response()->json($google->ping()));
    Route::get('photo', function (\App\Services\GoogleDriveService $google) {
        return response()->json($google->getDrivePhotos());
    });
    Route::get('json', function () {
        $data = json_decode(file_get_contents(database_path('seeders/Prod/gdrive.json')), true);
        $arr  = [];
        foreach ($data as $key => $value) {
            $arr[] = [
                'id_foto' => $value['id'],
                'nama'    => trim(preg_replace('/^\d+[\.,]?\s*/', '', $value['name'])),
                'kelas'   => str_replace('assets/students/', '', $value['folder']),
            ];
        }

        return response()->json($arr);
    });
});
// Menyajikan file dari disk media (Google Drive tidak punya URL langsung). Dipakai ImageUploadService::url()
Route::get('media/{path}', [\App\Http\Controllers\MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show');
Route::get('fronts/{id}', function () {
    return view('fronts.' . request()->segment(2));
});


Route::middleware(['auth', \App\Http\Middleware\RoutePermission::class])->prefix('dapuradmin')->group(function () {

    Route::post('/switch-lembaga', [HomeController::class, 'switchLembaga'])->name('switch-lembaga');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');

    Route::prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'index'])->name('profile');
        Route::post('/update', [ProfileController::class, 'update'])->name('profile.update');
        // dibatasi 6x/menit agar password lama tidak bisa ditebak berulang
        Route::post('/password', [ProfileController::class, 'password'])->middleware('throttle:6,1')->name('profile.password');
    });


    Route::get('open-pdf', [HomeController::class, 'openPdf'])->name('open-pdf');
    Route::post('pdf-generate', [HomeController::class, 'generatePdfWithNotes'])->name('pdf.generate');
    Route::get('view-pdf/{filename}', [HomeController::class, 'viewPdfWithNotes'])->name('pdf.view');

    Route::prefix('roles')->group(function () {
        Route::get('/', [RolesController::class, 'index'])->name('sys.roles');
        Route::get('/{id}/edit', [RolesController::class, 'edit'])->name('sys.roles.edit');
        Route::post('/', [RolesController::class, 'store'])->name('sys.roles.store');
        Route::post('/{id}/update', [RolesController::class, 'update'])->name('sys.roles.update');
        Route::delete('/{id}/destroy', [RolesController::class, 'destroy'])->name('sys.roles.destroy');

        // RBAC: matriks hak akses per role
        Route::post('/permissions/sync', [PermissionController::class, 'sync'])->name('sys.roles.permissions.sync');
        Route::get('/{id}/permissions', [PermissionController::class, 'edit'])->name('sys.roles.permissions');
        Route::post('/{id}/permissions', [PermissionController::class, 'update'])->name('sys.roles.permissions.update');
    });

    Route::prefix('users')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('sys.users');
        Route::post('/', [UsersController::class, 'store'])->name('sys.users.store');
        Route::get('/{id}/edit', [UsersController::class, 'edit'])->name('sys.users.edit');
        Route::post('/{id}/update', [UsersController::class, 'update'])->name('sys.users.update');
        Route::delete('/{id}/destroy', [UsersController::class, 'destroy'])->name('sys.users.destroy');
    });

    Route::prefix('classes')->group(function () {
        Route::get('/', [ClassesController::class, 'index'])->name('std.classes');
        Route::post('/', [ClassesController::class, 'store'])->name('std.classes.store');
        Route::get('/{id}/edit', [ClassesController::class, 'edit'])->name('std.classes.edit');
        Route::post('/{id}/update', [ClassesController::class, 'update'])->name('std.classes.update');
        Route::delete('/{id}/destroy', [ClassesController::class, 'destroy'])->name('std.classes.destroy');
    });

    Route::prefix('boarding')->group(function () {
        Route::get('/', [BoardingController::class, 'index'])->name('sys.boarding');
        Route::post('/', [BoardingController::class, 'store'])->name('sys.boarding.store');
        Route::get('/{id}/edit', [BoardingController::class, 'edit'])->name('sys.boarding.edit');
        Route::post('/{id}/update', [BoardingController::class, 'update'])->name('sys.boarding.update');
        Route::delete('/{id}/destroy', [BoardingController::class, 'destroy'])->name('sys.boarding.destroy');
    });

    Route::prefix('institution')->group(function () {
        Route::get('/', [SchoolInstitutionController::class, 'index'])->name('institution');
        Route::post('/', [SchoolInstitutionController::class, 'store'])->name('institution.store');
        Route::get('/{id}/edit', [SchoolInstitutionController::class, 'edit'])->name('institution.edit');
        Route::post('/{id}/update', [SchoolInstitutionController::class, 'update'])->name('institution.update');
        Route::post('/{id}/display', [SchoolInstitutionController::class, 'display'])->name('institution.display');
        Route::delete('/{id}/destroy', [SchoolInstitutionController::class, 'destroy'])->name('institution.destroy');
    });

    Route::prefix('academic-year')->group(function () {
        Route::get('/', [AcademicYearController::class, 'index'])->name('sys.academic-year');
        Route::post('/', [AcademicYearController::class, 'store'])->name('sys.academic-year.store');

        Route::get('/{id}/edit', [AcademicYearController::class, 'edit'])->name('sys.academic-year.edit');
        Route::post('/{id}/update', [AcademicYearController::class, 'update'])->name('sys.academic-year.update');
        Route::delete('/{id}/destroy', [AcademicYearController::class, 'destroy'])->name('sys.academic-year.destroy');
    });

    Route::prefix('semester')->group(function () {
        Route::get('/', [SemesterController::class, 'index'])->name('sys.semester');
        Route::post('/', [SemesterController::class, 'store'])->name('sys.semester.store');
        Route::get('/{id}/edit', [SemesterController::class, 'edit'])->name('sys.semester.edit');
        Route::post('/{id}/update', [SemesterController::class, 'update'])->name('sys.semester.update');
        Route::delete('/{id}/destroy', [SemesterController::class, 'destroy'])->name('sys.semester.destroy');
    });

    Route::prefix('academic-calendar')->group(function () {
        Route::get('/', [AcademicCalendarController::class, 'index'])->name('sys.academic-calendar');
        Route::post('/', [AcademicCalendarController::class, 'store'])->name('sys.academic-calendar.store');
        Route::get('/{id}/edit', [AcademicCalendarController::class, 'edit'])->name('sys.academic-calendar.edit');
        Route::post('/{id}/update', [AcademicCalendarController::class, 'update'])->name('sys.academic-calendar.update');
        Route::delete('/{id}/destroy', [AcademicCalendarController::class, 'destroy'])->name('sys.academic-calendar.destroy');
    });

    Route::prefix('attendance-schedules')->group(function () {
        Route::get('/', [AttendanceScheduleController::class, 'index'])->name('core.attendance-schedules');
        Route::get('/{id}/edit', [AttendanceScheduleController::class, 'edit'])->name('core.attendance-schedules.edit');
        Route::post('/{id}/update', [AttendanceScheduleController::class, 'update'])->name('core.attendance-schedules.update');
    });

    // Jadwal khusus (ujian): permission mengikuti menu Jadwal Presensi (lihat 'covers' di mainMenu()).
    Route::prefix('special-schedules')->group(function () {
        Route::get('/', [SpecialScheduleController::class, 'index'])->name('core.special-schedules');
        Route::get('/form/{id?}', [SpecialScheduleController::class, 'form'])->name('core.special-schedules.edit');
        Route::post('/save/{id?}', [SpecialScheduleController::class, 'save'])->name('core.special-schedules.update');
        Route::delete('/{id}/remove', [SpecialScheduleController::class, 'remove'])->name('core.special-schedules.remove');
    });

    Route::prefix('attendance-automatic')->group(function () {
        Route::get('/', [AttendanceAutomaticController::class, 'index'])->name('core.attendance-automatic');
        Route::get('/students', [AttendanceAutomaticController::class, 'students'])->name('core.attendance-automatic.students');
        Route::post('/', [AttendanceAutomaticController::class, 'store'])->name('core.attendance-automatic.store');
        Route::get('/{id}/show', [AttendanceAutomaticController::class, 'show'])->name('core.attendance-automatic.show');
        Route::post('/{id}/persons', [AttendanceAutomaticController::class, 'storePerson'])->name('core.attendance-automatic.person.store');
        Route::delete('/{id}/persons/{studentId}', [AttendanceAutomaticController::class, 'destroyPerson'])->name('core.attendance-automatic.person.destroy');
        Route::get('/{id}/edit', [AttendanceAutomaticController::class, 'edit'])->name('core.attendance-automatic.edit');
        Route::post('/{id}/update', [AttendanceAutomaticController::class, 'update'])->name('core.attendance-automatic.update');
        Route::delete('/{id}/destroy', [AttendanceAutomaticController::class, 'destroy'])->name('core.attendance-automatic.destroy');
    });

    Route::prefix('attendance')->group(function () {
        Route::get('/scan', [CoreAttendanceController::class, 'scan'])->name('core.attendance.scan');
        Route::post('/scan', [CoreAttendanceController::class, 'storeScan'])->name('core.attendance.store-scan');
        Route::post('/snapshot', [CoreAttendanceController::class, 'snapshot'])->name('core.attendance.snapshot');
        Route::get('/dashboard', [CoreAttendanceController::class, 'dashboard'])->name('core.attendance.dashboard');
    });


    // Card Design (desain kartu) - Global di Core
    Route::prefix('card-design')->group(function () {
        Route::get('/', [\App\Http\Controllers\Core\CardTemplateController::class, 'index'])->name('core.card-template.index');
        Route::post('/', [\App\Http\Controllers\Core\CardTemplateController::class, 'store'])->name('core.card-template.store');
        Route::get('/{id}/edit', [\App\Http\Controllers\Core\CardTemplateController::class, 'edit'])->name('core.card-template.edit');
        Route::get('/{id}/preview', [\App\Http\Controllers\Core\CardTemplateController::class, 'preview'])->name('core.card-template.preview');
        Route::post('/{id}/update', [\App\Http\Controllers\Core\CardTemplateController::class, 'update'])->name('core.card-template.update');
        Route::post('upload-font', [\App\Http\Controllers\Core\CardTemplateController::class, 'uploadFont'])->name('core.card-template.upload-font');
        Route::delete('/{id}', [\App\Http\Controllers\Core\CardTemplateController::class, 'destroy'])->name('core.card-template.destroy');
        Route::post('/{id}/set-active', [\App\Http\Controllers\Core\CardTemplateController::class, 'setActive'])->name('core.card-template.set-active');
    });


    Route::prefix('student')->group(function () {
        Route::get('/', [StudentController::class, 'index'])->name('std.student');
        Route::post('/', [StudentController::class, 'store'])->name('std.student.store');
        Route::post('/import', [StudentController::class, 'import'])->name('std.student.import');

        // Import Excel siswa (halaman: unduh template -> upload -> preview/edit sel -> import)
        // Nama route berakhiran create/store agar RBAC meminta permission "create" siswa.
        Route::get('/import-excel', [StudentImportController::class, 'index'])->name('std.student.import-excel.create');
        Route::get('/import-excel/template', [StudentImportController::class, 'template'])->name('std.student.import-excel.template');
        Route::post('/import-excel/preview', [StudentImportController::class, 'preview'])->name('std.student.import-excel.preview.store');
        Route::post('/import-excel/validate', [StudentImportController::class, 'validateRows'])->name('std.student.import-excel.validate.store');
        Route::post('/import-excel/commit', [StudentImportController::class, 'commit'])->name('std.student.import-excel.commit.store');
        Route::post('/resend', [StudentController::class, 'resend'])->name('std.student.resend');
        Route::get('/{id}/detail', [StudentController::class, 'detail'])->name('std.student.detail');
        Route::get('/{id}/recommendation', [StudentController::class, 'recommendation'])->name('std.student.recommendation');
        Route::get('/{id}/edit', [StudentController::class, 'edit'])->name('std.student.edit');
        Route::post('/{id}/update', [StudentController::class, 'update'])->name('std.student.update');
        Route::post('/{id}/update-code', [StudentController::class, 'updateCode'])->name('std.student.update-code');
        Route::delete('/{id}/destroy', [StudentController::class, 'destroy'])->name('std.student.destroy');

        // Promotion (kenaikan kelas)
        Route::get('/promotion', [\App\Http\Controllers\Std\PromotionController::class, 'index'])->name('std.student.promotion');
        Route::post('/promotion/students', [\App\Http\Controllers\Std\PromotionController::class, 'students'])->name('std.student.promotion.students');
        Route::post('/promotion', [\App\Http\Controllers\Std\PromotionController::class, 'promote'])->name('std.student.promotion.submit');

        // Graduation (kelulusan)
        Route::get('/graduation', [\App\Http\Controllers\Std\GraduationController::class, 'index'])->name('std.student.graduation');
        Route::get('/graduation/{id}', [\App\Http\Controllers\Std\GraduationController::class, 'detail'])->name('std.student.graduation.detail');
        Route::post('/graduation/students', [\App\Http\Controllers\Std\GraduationController::class, 'students'])->name('std.student.graduation.students');
        Route::post('/graduation', [\App\Http\Controllers\Std\GraduationController::class, 'graduate'])->name('std.student.graduation.submit');


        // Student Card (cetak kartu siswa)
        Route::get('/card', [\App\Http\Controllers\Std\StudentCardController::class, 'index'])->name('std.student.card');
        Route::post('/card/students', [\App\Http\Controllers\Std\StudentCardController::class, 'students'])->name('std.student.card.students');
        Route::get('/card/{id}/preview', [\App\Http\Controllers\Std\StudentCardController::class, 'preview'])->name('std.student.card.preview');
        Route::post('/card/print', [\App\Http\Controllers\Std\StudentCardController::class, 'print'])->name('std.student.card.print');
        Route::post('/card/render', [\App\Http\Controllers\Std\StudentCardController::class, 'render'])->name('std.student.card.render');
    });

    Route::prefix('teachers-and-staff')->group(function () {
        Route::get('/', [PersonnelController::class, 'index'])->name('edu.teachers-and-staff');
        Route::post('/', [PersonnelController::class, 'store'])->name('edu.teachers-and-staff.store');
        Route::get('/datatable', [PersonnelController::class, 'datatable'])->name('edu.teachers-and-staff.datatable');
        Route::get('/role-permissions/{roleId}', [PersonnelController::class, 'rolePermissions'])->name('edu.teachers-and-staff.role-permissions');
        Route::get('/{id}/show', [PersonnelController::class, 'show'])->name('edu.teachers-and-staff.show');
        Route::post('/{id}/update', [PersonnelController::class, 'update'])->name('edu.teachers-and-staff.update');
        Route::delete('/{id}/destroy', [PersonnelController::class, 'destroy'])->name('edu.teachers-and-staff.destroy');
        Route::post('/{id}/update-code', [PersonnelController::class, 'updateCode'])->name('edu.teachers-and-staff.update-code');
    });

    Route::prefix('division')->group(function () {
        Route::get('/', [DivisionController::class, 'index'])->name('core.division');
        Route::post('/', [DivisionController::class, 'store'])->name('core.division.store');
        Route::get('/{id}/edit', [DivisionController::class, 'edit'])->name('core.division.edit');
        Route::post('/{id}/update', [DivisionController::class, 'update'])->name('core.division.update');
        Route::delete('/{id}/destroy', [DivisionController::class, 'destroy'])->name('core.division.destroy');
    });

    Route::prefix('subject')->group(function () {
        Route::get('/', [SubjectController::class, 'index'])->name('edu.subject');
        Route::post('/', [SubjectController::class, 'store'])->name('edu.subject.store');
        Route::get('/{id}/edit', [SubjectController::class, 'edit'])->name('edu.subject.edit');
        Route::post('/{id}/update', [SubjectController::class, 'update'])->name('edu.subject.update');
        Route::delete('/{id}/destroy', [SubjectController::class, 'destroy'])->name('edu.subject.destroy');
    });

    Route::prefix('violation-severity')->group(function () {
        Route::get('/', [ViolationSeverityController::class, 'index'])->name('edu.violation-severity');
        Route::post('/', [ViolationSeverityController::class, 'store'])->name('edu.violation-severity.store');
        Route::get('/{id}/edit', [ViolationSeverityController::class, 'edit'])->name('edu.violation-severity.edit');
        Route::post('/{id}/update', [ViolationSeverityController::class, 'update'])->name('edu.violation-severity.update');
        Route::delete('/{id}/destroy', [ViolationSeverityController::class, 'destroy'])->name('edu.violation-severity.destroy');
    });

    Route::prefix('violation-category')->group(function () {
        Route::get('/', [ViolationCategoryController::class, 'index'])->name('edu.violation-category');
        Route::post('/', [ViolationCategoryController::class, 'store'])->name('edu.violation-category.store');
        Route::get('/{id}/edit', [ViolationCategoryController::class, 'edit'])->name('edu.violation-category.edit');
        Route::post('/{id}/update', [ViolationCategoryController::class, 'update'])->name('edu.violation-category.update');
        Route::delete('/{id}/destroy', [ViolationCategoryController::class, 'destroy'])->name('edu.violation-category.destroy');
    });

    Route::prefix('achievement-severity')->group(function () {
        Route::get('/', [AchievementSeverityController::class, 'index'])->name('edu.achievement-severity');
        Route::post('/', [AchievementSeverityController::class, 'store'])->name('edu.achievement-severity.store');
        Route::get('/{id}/edit', [AchievementSeverityController::class, 'edit'])->name('edu.achievement-severity.edit');
        Route::post('/{id}/update', [AchievementSeverityController::class, 'update'])->name('edu.achievement-severity.update');
        Route::delete('/{id}/destroy', [AchievementSeverityController::class, 'destroy'])->name('edu.achievement-severity.destroy');
    });

    Route::prefix('achievement-category')->group(function () {
        Route::get('/', [AchievementCategoryController::class, 'index'])->name('edu.achievement-category');
        Route::post('/', [AchievementCategoryController::class, 'store'])->name('edu.achievement-category.store');
        Route::get('/{id}/edit', [AchievementCategoryController::class, 'edit'])->name('edu.achievement-category.edit');
        Route::post('/{id}/update', [AchievementCategoryController::class, 'update'])->name('edu.achievement-category.update');
        Route::delete('/{id}/destroy', [AchievementCategoryController::class, 'destroy'])->name('edu.achievement-category.destroy');
    });

    Route::prefix('sp-rule')->group(function () {
        Route::get('/', [SpRuleController::class, 'index'])->name('edu.sp-rule');
        Route::post('/', [SpRuleController::class, 'store'])->name('edu.sp-rule.store');
        Route::get('/{id}/edit', [SpRuleController::class, 'edit'])->name('edu.sp-rule.edit');
        Route::post('/{id}/update', [SpRuleController::class, 'update'])->name('edu.sp-rule.update');
        Route::delete('/{id}/destroy', [SpRuleController::class, 'destroy'])->name('edu.sp-rule.destroy');
    });

    Route::prefix('student-violation')->group(function () {
        Route::get('/', [StudentViolationController::class, 'index'])->name('edu.student-violation');
        Route::post('/', [StudentViolationController::class, 'store'])->name('edu.student-violation.store');
        Route::get('/minute/{id}', [StudentViolationController::class, 'minute'])->name('edu.student-violation.minute');
        Route::get('/{id}/show', [StudentViolationController::class, 'show'])->name('edu.student-violation.show');
        Route::post('/{id}/status', [StudentViolationController::class, 'changeStatus'])->name('edu.student-violation.status');
        Route::get('/{id}/edit', [StudentViolationController::class, 'edit'])->name('edu.student-violation.edit');
        Route::post('/{id}/update', [StudentViolationController::class, 'update'])->name('edu.student-violation.update');
        Route::delete('/{id}/destroy', [StudentViolationController::class, 'destroy'])->name('edu.student-violation.destroy');
    });

    Route::prefix('record-student-violation')->group(function () {
        Route::get('/', [RecordStudentViolationController::class, 'index'])->name('edu.record-student-violation');
        Route::post('/', [RecordStudentViolationController::class, 'store'])->name('edu.record-student-violation.store');
        Route::get('/minute/{id}', [RecordStudentViolationController::class, 'minute'])->name('edu.record-student-violation.minute');
        Route::get('/{id}/show', [RecordStudentViolationController::class, 'show'])->name('edu.record-student-violation.show');
        Route::post('/{id}/status', [RecordStudentViolationController::class, 'changeStatus'])->name('edu.record-student-violation.status');
        Route::get('/{id}/edit', [RecordStudentViolationController::class, 'edit'])->name('edu.record-student-violation.edit');
        Route::post('/{id}/update', [RecordStudentViolationController::class, 'update'])->name('edu.record-student-violation.update');
        Route::delete('/{id}/destroy', [RecordStudentViolationController::class, 'destroy'])->name('edu.record-student-violation.destroy');
    });

    Route::prefix('student-achievement')->group(function () {
        Route::get('/', [StudentAchievementController::class, 'index'])->name('edu.student-achievement');
        Route::post('/', [StudentAchievementController::class, 'store'])->name('edu.student-achievement.store');
        Route::get('/{id}/show', [StudentAchievementController::class, 'show'])->name('edu.student-achievement.show');
        Route::post('/{id}/status', [StudentAchievementController::class, 'changeStatus'])->name('edu.student-achievement.status');
        Route::get('/{id}/edit', [StudentAchievementController::class, 'edit'])->name('edu.student-achievement.edit');
        Route::post('/{id}/update', [StudentAchievementController::class, 'update'])->name('edu.student-achievement.update');
        Route::delete('/{id}/destroy', [StudentAchievementController::class, 'destroy'])->name('edu.student-achievement.destroy');
    });

    Route::prefix('record-student-achievement')->group(function () {
        Route::get('/', [RecordStudentAchievementController::class, 'index'])->name('edu.record-student-achievement');
        Route::post('/', [RecordStudentAchievementController::class, 'store'])->name('edu.record-student-achievement.store');
        Route::get('/{id}/show', [RecordStudentAchievementController::class, 'show'])->name('edu.record-student-achievement.show');
        Route::post('/{id}/status', [RecordStudentAchievementController::class, 'changeStatus'])->name('edu.record-student-achievement.status');
        Route::get('/{id}/edit', [RecordStudentAchievementController::class, 'edit'])->name('edu.record-student-achievement.edit');
        Route::post('/{id}/update', [RecordStudentAchievementController::class, 'update'])->name('edu.record-student-achievement.update');
        Route::delete('/{id}/destroy', [RecordStudentAchievementController::class, 'destroy'])->name('edu.record-student-achievement.destroy');
    });

    Route::prefix('student-sp-letter')->group(function () {
        Route::get('/', [StudentSpLetterController::class, 'index'])->name('edu.student-sp-letter');
        Route::post('/', [StudentSpLetterController::class, 'store'])->name('edu.student-sp-letter.store');
        Route::get('/letter/{id}', [StudentSpLetterController::class, 'letter'])->name('edu.student-sp-letter.letter');
        Route::get('/letter/{id}/spem', [StudentSpLetterController::class, 'summons'])->name('edu.student-sp-letter.summons');
        Route::get('/{id}/show', [StudentSpLetterController::class, 'show'])->name('edu.student-sp-letter.show');
        Route::get('/{id}/edit', [StudentSpLetterController::class, 'edit'])->name('edu.student-sp-letter.edit');
        Route::post('/{id}/update', [StudentSpLetterController::class, 'update'])->name('edu.student-sp-letter.update');
        Route::post('/{id}/publish', [StudentSpLetterController::class, 'publish'])->name('edu.student-sp-letter.publish');
        Route::post('/{id}/revoke', [StudentSpLetterController::class, 'revoke'])->name('edu.student-sp-letter.revoke');
        Route::delete('/{id}/destroy', [StudentSpLetterController::class, 'destroy'])->name('edu.student-sp-letter.destroy');
    });

    Route::prefix('student-counseling-minute')->group(function () {
        Route::get('/', [StudentCounselingMinuteController::class, 'index'])->name('edu.student-counseling-minute');
        Route::post('/', [StudentCounselingMinuteController::class, 'store'])->name('edu.student-counseling-minute.store');
        Route::get('/{id}/edit', [StudentCounselingMinuteController::class, 'edit'])->name('edu.student-counseling-minute.edit');
        Route::post('/{id}/update', [StudentCounselingMinuteController::class, 'update'])->name('edu.student-counseling-minute.update');
        Route::delete('/{id}/destroy', [StudentCounselingMinuteController::class, 'destroy'])->name('edu.student-counseling-minute.destroy');
    });

    // Route::prefix('session-time')->group(function () {
    //     Route::get('/', [SessionTimeController::class, 'index'])->name('edu.session-time');
    //     Route::post('/', [SessionTimeController::class, 'store'])->name('edu.session-time.store');
    //     Route::get('/{id}/edit', [SessionTimeController::class, 'edit'])->name('edu.session-time.edit');
    //     Route::post('/{id}/update', [SessionTimeController::class, 'update'])->name('edu.session-time.update');
    //     Route::delete('/{id}/destroy', [SessionTimeController::class, 'destroy'])->name('edu.session-time.destroy');
    // });

    // Route::prefix('schedule')->group(function () {
    //     Route::get('/', [ScheduleController::class, 'index'])->name('edu.schedule');
    //     Route::post('/', [ScheduleController::class, 'store'])->name('edu.schedule.store');
    //     Route::get('/{id}/edit', [ScheduleController::class, 'edit'])->name('edu.schedule.edit');
    //     Route::post('/{id}/update', [ScheduleController::class, 'update'])->name('edu.schedule.update');
    //     Route::delete('/{id}/destroy', [ScheduleController::class, 'destroy'])->name('edu.schedule.destroy');
    //     Route::get('/by-day/{dayOfWeek}', [ScheduleController::class, 'getByDay'])->name('edu.schedule.by-day');
    // });

    // teacher-journal hide
    // Route::prefix('teacher-journal')->group(function () {
    //     Route::get('/', [TeacherJournalController::class, 'index'])->name('edu.teacher-journal');
    //     Route::get('/create', [TeacherJournalController::class, 'create'])->name('edu.teacher-journal.create');
    //     Route::post('/', [TeacherJournalController::class, 'store'])->name('edu.teacher-journal.store');
    //     Route::get('/{id}/edit', [TeacherJournalController::class, 'edit'])->name('edu.teacher-journal.edit');
    //     Route::post('/{id}/update', [TeacherJournalController::class, 'update'])->name('edu.teacher-journal.update');
    //     Route::delete('/{id}/destroy', [TeacherJournalController::class, 'destroy'])->name('edu.teacher-journal.destroy');
    //     Route::get('/students-by-class', [TeacherJournalController::class, 'getStudentsByClass'])->name('edu.teacher-journal.students');
    //     Route::get('/attendance', [TeacherJournalController::class, 'getAttendance'])->name('edu.teacher-journal.attendance');
    //     Route::get('/history', [TeacherJournalController::class, 'getHistory'])->name('edu.teacher-journal.history');
    // });

    Route::prefix('std-attendance')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('std.attendance');
        Route::post('/', [AttendanceController::class, 'store'])->name('std.attendance.store');
        Route::get('/{id}/edit', [AttendanceController::class, 'edit'])->name('std.attendance.edit');
        Route::post('/{id}/update', [AttendanceController::class, 'update'])->name('std.attendance.update');
        Route::delete('/{id}/destroy', [AttendanceController::class, 'destroy'])->name('std.attendance.destroy');
    });

    
    // routes/web.php: ganti blok summary yang lama dengan ini
    Route::prefix('summary')->group(function () {
        Route::get('/{id?}', [AttendanceController::class, 'summary'])->name('summary');

        // Koreksi absensi pada summary detail
        Route::post('/koreksi/{id}', [AttendanceController::class, 'koreksi'])->name('summary.koreksi');
        Route::get('/sp-letters/{studentId}', [AttendanceController::class, 'koreksiSpLetters'])->name('summary.sp-letters');
        Route::post('/sp-letters/{letterId}/revoke', [AttendanceController::class, 'koreksiRevokeSp'])->name('summary.sp-letters.revoke');
    });

    Route::prefix('history')->group(function () {
        Route::get('/{id?}', [AttendanceController::class, 'history'])->name('history');
    });

    Route::prefix('history-json')->group(function () {
        Route::get('/', [AttendanceController::class, 'historyJson'])->name('history.json');
    });

    Route::prefix('ppdb/jurusan')->group(function () {
        Route::get('/', [JurusanController::class, 'index'])->name('ppdb.jurusan');
        Route::post('/', [JurusanController::class, 'store'])->name('ppdb.jurusan.store');
        Route::get('/{id}/edit', [JurusanController::class, 'edit'])->name('ppdb.jurusan.edit');
        Route::post('/{id}/update', [JurusanController::class, 'update'])->name('ppdb.jurusan.update');
        Route::delete('/{id}/destroy', [JurusanController::class, 'destroy'])->name('ppdb.jurusan.destroy');
    });

    Route::prefix('ppdb/applicant')->group(function () {
        Route::get('/', [ApplicantController::class, 'index'])->name('ppdb.applicant');
        Route::get('/{id}/{doc}/document', [ApplicantController::class, 'document'])->name('ppdb.applicant.document');        
        Route::get('/{id}/detail', [ApplicantController::class, 'detail'])->name('ppdb.applicant.detail');
        Route::post('/{id}/accept', [ApplicantController::class, 'accept'])->name('ppdb.applicant.accept');
        Route::post('/{id}/reject', [ApplicantController::class, 'reject'])->name('ppdb.applicant.reject');
    });

    Route::prefix('ppdb/registration-schedule')->group(function () {
        Route::get('/', [RegistrationScheduleController::class, 'index'])->name('ppdb.registration-schedule');
        Route::post('/', [RegistrationScheduleController::class, 'store'])->name('ppdb.registration-schedule.store');
        Route::get('/{id}/edit', [RegistrationScheduleController::class, 'edit'])->name('ppdb.registration-schedule.edit');
        Route::post('/{id}/update', [RegistrationScheduleController::class, 'update'])->name('ppdb.registration-schedule.update');
        Route::delete('/{id}/destroy', [RegistrationScheduleController::class, 'destroy'])->name('ppdb.registration-schedule.destroy');
    });

    Route::prefix('ppdb/registration-document')->group(function () {
        Route::get('/', [RegistrationDocumentController::class, 'index'])->name('ppdb.registration-document');
        Route::post('/', [RegistrationDocumentController::class, 'store'])->name('ppdb.registration-document.store');
        Route::get('/{id}/edit', [RegistrationDocumentController::class, 'edit'])->name('ppdb.registration-document.edit');
        Route::post('/{id}/update', [RegistrationDocumentController::class, 'update'])->name('ppdb.registration-document.update');
        Route::delete('/{id}/destroy', [RegistrationDocumentController::class, 'destroy'])->name('ppdb.registration-document.destroy');
    });

    Route::prefix('ppdb/setting')->group(function () {
        Route::get('/', [SettingController::class, 'index'])->name('ppdb.setting');
        Route::post('/', [SettingController::class, 'store'])->name('ppdb.setting.store');
        Route::get('/{id}/edit', [SettingController::class, 'edit'])->name('ppdb.setting.edit');
        Route::post('/{id}/update', [SettingController::class, 'update'])->name('ppdb.setting.update');
        Route::delete('/{id}/destroy', [SettingController::class, 'destroy'])->name('ppdb.setting.destroy');
    });

    Route::prefix('portal')->group(function () {
        Route::prefix('news')->group(function () {
            Route::get('/', [NewsController::class, 'index'])->name('portal.news');
            Route::get('/create', [NewsController::class, 'create'])->name('portal.news.create');
            Route::get('/{id}/preview', [NewsController::class, 'preview'])->name('portal.news.preview');
            Route::post('/{id}/preview', [NewsController::class, 'preview'])->name('portal.news.preview.comment');
            Route::post('/', [NewsController::class, 'store'])->name('portal.news.store');
            Route::get('/{id}/edit', [NewsController::class, 'edit'])->name('portal.news.edit');
            Route::post('/{id}/update', [NewsController::class, 'update'])->name('portal.news.update');
            Route::delete('/{id}/destroy', [NewsController::class, 'destroy'])->name('portal.news.destroy');
        });

        Route::prefix('menu')->group(function () {
            Route::get('/', [MenuController::class, 'index'])->name('portal.menu');
            Route::post('/', [MenuController::class, 'store'])->name('portal.menu.store');
            Route::get('/{id}/edit', [MenuController::class, 'edit'])->name('portal.menu.edit');
            Route::post('/{id}/update', [MenuController::class, 'update'])->name('portal.menu.update');
            Route::delete('/{id}/destroy', [MenuController::class, 'destroy'])->name('portal.menu.destroy');
        });

        Route::prefix('tag')->group(function () {
            Route::get('/', [TagController::class, 'index'])->name('portal.tag');
            Route::post('/', [TagController::class, 'store'])->name('portal.tag.store');
            Route::get('/{id}/edit', [TagController::class, 'edit'])->name('portal.tag.edit');
            Route::post('/{id}/update', [TagController::class, 'update'])->name('portal.tag.update');
            Route::delete('/{id}/destroy', [TagController::class, 'destroy'])->name('portal.tag.destroy');
        });

        Route::prefix('display')->group(function () {
            Route::get('/', [DisplayController::class, 'index'])->name('portal.display');
            Route::post('/{id}/update', [DisplayController::class, 'update'])->name('portal.display.update');

            Route::prefix('social-media')->group(function () {
                Route::get('/', [SocialMediaController::class, 'index'])->name('portal.display.social-media');
                Route::post('/', [SocialMediaController::class, 'store'])->name('portal.display.social-media.store');
                Route::get('/{id}/edit', [SocialMediaController::class, 'edit'])->name('portal.display.social-media.edit');
                Route::post('/{id}/update', [SocialMediaController::class, 'update'])->name('portal.display.social-media.update');
                Route::delete('/{id}/destroy', [SocialMediaController::class, 'destroy'])->name('portal.display.social-media.destroy');
            });

            Route::prefix('section')->group(function () {
                Route::get('/', [SectionController::class, 'index'])->name('portal.display.section');
                Route::get('/menu', [SectionController::class, 'menu'])->name('portal.display.section.menu');
                Route::post('/', [SectionController::class, 'store'])->name('portal.display.section.store');
                Route::get('/{id}/edit', [SectionController::class, 'edit'])->name('portal.display.section.edit');
                Route::post('/{id}/update', [SectionController::class, 'update'])->name('portal.display.section.update');
                Route::delete('/{id}/destroy', [SectionController::class, 'destroy'])->name('portal.display.section.destroy');
            });

            Route::prefix('alumni-story')->group(function () {
                Route::get('/', [AlumniStoryController::class, 'index'])->name('portal.display.alumni-story');
                Route::post('/', [AlumniStoryController::class, 'store'])->name('portal.display.alumni-story.store');
                Route::get('/{id}/edit', [AlumniStoryController::class, 'edit'])->name('portal.display.alumni-story.edit');
                Route::post('/{id}/update', [AlumniStoryController::class, 'update'])->name('portal.display.alumni-story.update');
                Route::delete('/{id}/destroy', [AlumniStoryController::class, 'destroy'])->name('portal.display.alumni-story.destroy');
            });
        });
    });
});

Route::get('/pendaftaran', [ApplicantController::class, 'create'])->name('ppdb.registration.create');
Route::post('/pendaftaran', [ApplicantController::class, 'store'])->name('ppdb.registration.store');
Route::get('/{slug?}', [PortalController::class, 'portal'])->name('portal');
Route::post('/{slug?}', [PortalController::class, 'portal'])->name('post.portal');
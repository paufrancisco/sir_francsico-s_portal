<?php

use App\Http\Controllers\Admin\LogController;
use App\Http\Middleware\LogStudentPortalAccess;
use App\Http\Middleware\HydratePortalStudent;
use App\Http\Middleware\RequireStudentPhoto;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\PortalLoginController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\StudentImportController;
use App\Http\Controllers\Admin\GradeImportController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Admin\AdminChatController;
use App\Http\Controllers\Admin\AdminFaqController;
use App\Http\Controllers\GradeCorrectionController;
use App\Http\Controllers\Admin\GradeController;
use App\Models\Section;
use App\Http\Controllers\SeatingController;
use App\Http\Controllers\TopicController;
use App\Http\Controllers\PortalAppointmentController;
use App\Http\Controllers\Admin\AdminFacultyAvailabilityController;
use App\Http\Controllers\ClassmateMessageController;
use App\Http\Controllers\GameController;

// =========================================================
// TEMPORARY - fix admin password (walang bcrypt hash sa DB)
// REMOVE THIS ROUTE AFTER USING IT ONCE. Security risk kung
// naiwan ito nakabukas - kahit sino pwedeng mag-reset ng
// admin password kung malaman nila itong URL na ito.
// =========================================================
// =========================================================
// END TEMPORARY ROUTE
// =========================================================

Route::middleware(['auth'])->prefix('paulo')->name('admin.')->group(function () {

    Route::post('sections/{section}/topics', [TopicController::class, 'store']);
    Route::patch('topics/{topic}/details', [TopicController::class, 'updateDetails']); // uses _method: patch via Inertia form
    Route::patch('topics/{topic}/archive', [TopicController::class, 'archive']);
    Route::patch('topics/{topic}/restore', [TopicController::class, 'restore']);
    Route::delete('topics/{topic}', [TopicController::class, 'destroy']);



    Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('sections', SectionController::class);
    Route::get('credentials', [\App\Http\Controllers\Admin\CredentialExportController::class, 'show'])->name('credentials.show');
    Route::post('credentials', [\App\Http\Controllers\Admin\CredentialExportController::class, 'export'])->name('credentials.export');

    Route::get('sections/{section}/students/import', [StudentImportController::class, 'create'])->name('sections.students.import');
    Route::post('sections/{section}/students/import', [StudentImportController::class, 'store'])->name('sections.students.import.store');
    Route::post('sections/{section}/students/reveal', [SectionController::class, 'revealStudents'])->name('sections.students.reveal');

    Route::get('grades/import', [GradeImportController::class, 'create'])->name('grades.import');
    Route::post('sections/{section}/grades/import', [GradeImportController::class, 'store'])->name('sections.grades.import.store');

    Route::resource('announcements', AnnouncementController::class)->except(['show']);

    Route::get('students', [StudentController::class, 'index'])->name('students.index');
    Route::post('students/reveal', [StudentController::class, 'reveal'])->name('students.reveal');

    Route::get('chat', [AdminChatController::class, 'index'])->name('chat.index');
    Route::get('chat/{student}', [AdminChatController::class, 'show'])->name('chat.show');
    Route::post('chat/{student}/reply', [AdminChatController::class, 'reply'])->name('chat.reply');

    Route::get('faqs', [AdminFaqController::class, 'index'])->name('faqs.index');
    Route::post('faqs', [AdminFaqController::class, 'store'])->name('faqs.store');
    Route::put('faqs/{faq}', [AdminFaqController::class, 'update'])->name('faqs.update');
    Route::delete('faqs/{faq}', [AdminFaqController::class, 'destroy'])->name('faqs.destroy');

    // Admin-facing (naka-loob na sa auth middleware group at prefix('paulo') sa itaas)
    Route::get('grade-corrections', [GradeCorrectionController::class, 'index'])->name('grade-corrections.index');
    Route::patch('grade-corrections/{gradeCorrection}/resolve', [GradeCorrectionController::class, 'resolve'])->name('grade-corrections.resolve');
    Route::post('grade-corrections/archive', [GradeCorrectionController::class, 'archiveMany'])->name('grade-corrections.archive');
    Route::post('grade-corrections/unarchive', [GradeCorrectionController::class, 'unarchiveMany'])->name('grade-corrections.unarchive');
    Route::post('grade-corrections/deadline', [GradeCorrectionController::class, 'setDeadline'])->name('grade-corrections.deadline');
    Route::post('grade-corrections/default-period', [GradeCorrectionController::class, 'setDefaultPeriod'])->name('grade-corrections.default-period');

    Route::get('archives', [ArchiveController::class, 'index'])->name('archives.index');
    Route::post('archives', [ArchiveController::class, 'store'])->name('archives.store');
    Route::post('sections/{section}/restore', [ArchiveController::class, 'restore'])->name('sections.restore');
    Route::get('students/{student}/grades', [GradeController::class, 'forStudent'])->name('students.grades');
    Route::patch('grades/{grade}', [GradeController::class, 'update'])->name('grades.update');

    Route::delete('sections/{section}/students/{student}/grades', [GradeController::class, 'destroyForStudent'])
    ->name('sections.students.grades.destroy');
    Route::post('sections/{section}/students', [SectionController::class, 'storeStudent'])->name('sections.students.store');
    Route::patch('sections/{section}/students/{student}', [SectionController::class, 'updateStudent'])->name('sections.students.update');
    Route::delete('sections/{section}/students/{student}', [SectionController::class, 'destroyStudent'])->name('sections.students.destroy');
    Route::delete('sections/{section}/students', [SectionController::class, 'destroyStudents'])->name('sections.students.destroyMany');

    Route::post('sections/{section}/students/{student}/photo', [SectionController::class, 'updatePhoto'])->name('sections.students.photo.update');
    Route::delete('sections/{section}/students/{student}/photo', [SectionController::class, 'deletePhoto'])->name('sections.students.photo.destroy');
    Route::post('sections/{section}/students/photos/import', [SectionController::class, 'importPhotos'])->name('sections.students.photos.import');

    Route::delete('sections/{section}/grades', [GradeController::class, 'destroyForStudents'])->name('sections.grades.destroyMany');

    Route::get('sections/{section}/students/{student}/grades', [GradeController::class, 'forStudentInSection'])->name('sections.students.grades.show');
    Route::post('grades', [GradeController::class, 'store'])->name('grades.store');

    Route::get('seating', [SeatingController::class, 'index'])->name('seating.index');
    Route::post('seating/assign', [SeatingController::class, 'assign'])->name('seating.assign');
    Route::post('seating/unassign', [SeatingController::class, 'unassign'])->name('seating.unassign');
    Route::post('seating/aura/bulk', [SeatingController::class, 'bulkAdjustAura'])->name('seating.aura.bulk');
    Route::get('seating/aura/summary', [SeatingController::class, 'auraSummary'])->name('seating.aura.summary');
    Route::post('seating/aura/reset', [SeatingController::class, 'resetAura'])->name('seating.aura.reset');
    
    Route::patch('students/{student}/aura', [SeatingController::class, 'adjustAura'])->name('students.aura');




    Route::get('logs', [LogController::class, 'index'])->name('logs.index');
    Route::post('activity/read', [LogController::class, 'markRead'])->name('activity.read');
    // Faculty availability (Set an appointment feature) — dito mo ina-admin yung available times mo
    Route::get('availability', [AdminFacultyAvailabilityController::class, 'index'])->name('availability.index');
    Route::post('availability', [AdminFacultyAvailabilityController::class, 'store'])->name('availability.store');
    Route::patch('availability/{availability}', [AdminFacultyAvailabilityController::class, 'update'])->name('availability.update');
    Route::delete('availability/{availability}', [AdminFacultyAvailabilityController::class, 'destroy'])->name('availability.destroy');
    Route::patch('appointments/{appointment}/resolve', [AdminFacultyAvailabilityController::class, 'resolve'])->name('appointments.resolve');
});

Route::post('/portal/login', [PortalLoginController::class, 'store'])
    ->middleware(['throttle:portal-verify', LogStudentPortalAccess::class.':portal', RequireStudentPhoto::class]);
Route::post('/portal/logout', [PortalLoginController::class, 'destroy']);

Route::middleware(HydratePortalStudent::class)->group(function () {
    Route::post('/portal/chat/verify', [ChatController::class, 'verify'])->middleware(['throttle:portal-verify', LogStudentPortalAccess::class.':chat', RequireStudentPhoto::class]);
    Route::post('/portal/chat/send', [ChatController::class, 'send'])->middleware('throttle:20,1');
    Route::get('/portal/chat/history', [ChatController::class, 'history'])->middleware('throttle:300,1');

    Route::post('/portal/grades/verify', [StudentDashboardController::class, 'verifyGrades'])
        ->middleware(['throttle:portal-verify', LogStudentPortalAccess::class.':grades', RequireStudentPhoto::class]) // Reminder: per-student limit, see portal-verify in AppServiceProvider
        ->name('portal.grades.verify');
    Route::post('/portal/grades/change-password', [StudentDashboardController::class, 'changePassword'])
        ->middleware('throttle:portal-verify')
        ->name('portal.grades.change-password');

    // Student-facing grade correction (public, verified via student_number+password sa request body)
    Route::post('/portal/grades/correction', [GradeCorrectionController::class, 'store'])->middleware('throttle:portal-verify');
    Route::delete('/portal/grades/correction/{gradeCorrection}', [GradeCorrectionController::class, 'cancel'])
        ->middleware('throttle:portal-verify');

    // Student-facing "Set an appointment" (public, verified via student_number+password sa request body)
    Route::post('/portal/appointments/verify', [PortalAppointmentController::class, 'verify'])
        ->middleware(['throttle:portal-verify', LogStudentPortalAccess::class.':appointments', RequireStudentPhoto::class]);
    Route::post('/portal/appointments/available', [PortalAppointmentController::class, 'available'])
        ->middleware('throttle:portal-verify');
    Route::post('/portal/appointments/book', [PortalAppointmentController::class, 'book'])
        ->middleware('throttle:portal-verify');
    Route::delete('/portal/appointments/{appointment}', [PortalAppointmentController::class, 'destroy'])
        ->middleware('throttle:portal-verify');

    // Classmate messages under the photo slideshow (GET public list, POST verified via student_number+password sa request body)
    Route::get('/portal/classmate-messages', [ClassmateMessageController::class, 'index'])
        ->middleware('throttle:600,1');
    Route::post('/portal/classmate-messages', [ClassmateMessageController::class, 'store'])
        ->middleware('throttle:portal-verify');
    Route::patch('/portal/classmate-messages/{classmateMessage}', [ClassmateMessageController::class, 'update'])
        ->middleware('throttle:portal-verify');
    Route::delete('/portal/classmate-messages/{classmateMessage}', [ClassmateMessageController::class, 'destroy'])
        ->middleware('throttle:portal-verify');




    // Student card frame: sign in, then choose (no frame in body = verify only)
    Route::post('/portal/student-frame', \App\Http\Controllers\StudentFrameController::class)
        ->middleware('throttle:portal-verify');
    // Freedom wall: anonymous sticker notes per section (posting needs sign-in)
    Route::get('/portal/freedom-wall', [\App\Http\Controllers\FreedomWallController::class, 'index']);
    Route::get('/portal/freedom-wall/me', [\App\Http\Controllers\FreedomWallController::class, 'me']);

    // Class posts: photo posts with captions and reactions (posting needs sign-in)
    Route::get('/portal/posts', [\App\Http\Controllers\PortalPostController::class, 'index']);
    Route::post('/portal/posts', [\App\Http\Controllers\PortalPostController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/portal/posts/{portalPost}/react', [\App\Http\Controllers\PortalPostController::class, 'react'])->middleware('throttle:60,1');
    Route::patch('/portal/posts/{portalPost}', [\App\Http\Controllers\PortalPostController::class, 'update'])
        ->whereNumber('portalPost')->middleware('throttle:20,1');
    Route::post('/portal/freedom-wall', [\App\Http\Controllers\FreedomWallController::class, 'store'])
        ->middleware('throttle:portal-verify');
    Route::post('/portal/freedom-wall/{freedomWallPost}/like', [\App\Http\Controllers\FreedomWallController::class, 'like'])
        ->middleware('throttle:30,1');
    Route::get('/portal/freedom-wall/{freedomWallPost}/replies', [\App\Http\Controllers\FreedomWallController::class, 'replies']);
    Route::post('/portal/freedom-wall/{freedomWallPost}/reply', [\App\Http\Controllers\FreedomWallController::class, 'reply'])
        ->middleware('throttle:portal-verify');
    Route::get('/', [StudentDashboardController::class, 'index']);

    // Student photo upload (required before sign-in; max 40KB)
    Route::post('/portal/photo/upload', [\App\Http\Controllers\StudentPhotoController::class, 'store'])
        ->middleware('throttle:portal-verify');

    // Student change photo (verified via student_number + password; 5 changes/hour/student)
    Route::post('/portal/photo/change', [\App\Http\Controllers\StudentPhotoController::class, 'change'])
        ->middleware('throttle:portal-verify');
});

Route::get('/dashboard', function () {
    return redirect('/paulo');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});




require __DIR__.'/auth.php';
Route::middleware(['auth'])->prefix('paulo')->name('admin.')->group(function () {
    Route::post('/freedom-wall/{id}/toggle-hidden', [\App\Http\Controllers\Admin\LogController::class, 'toggleWallPost'])
        ->whereNumber('id')->name('wall.toggle');
});

Route::middleware(['auth'])->prefix('paulo')->name('admin.')->group(function () {
    Route::delete('/freedom-wall/{freedomWallPost}', [\App\Http\Controllers\FreedomWallController::class, 'destroy'])
        ->name('wall.destroy');
    Route::delete('/portal-posts/{portalPost}', [\App\Http\Controllers\PortalPostController::class, 'destroy'])
        ->whereNumber('portalPost')->name('portal-posts.destroy');
});

Route::get('/bulk-import', fn () => \Inertia\Inertia::render('BulkImport'))
    ->name('bulk-import');

Route::post('/bulk-import/log', [\App\Http\Controllers\BulkImportLogController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('bulk-import.log');

Route::get('/game', [GameController::class, 'index']);
Route::get('/game/state', [GameController::class, 'state']);
Route::post('/game/answer', [GameController::class, 'submit']);

Route::middleware('auth')->prefix('game/host')->group(function () {
    Route::post('/reveal', [GameController::class, 'reveal']);
    Route::post('/next', [GameController::class, 'next']);
    Route::post('/reset', [GameController::class, 'reset']);
    Route::post('/manual', [GameController::class, 'manual']);
});

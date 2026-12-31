<?php
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TodoController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\UserController;
use App\Models\FAQ;
use App\Models\ContactForum;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\SubjectController;
use App\Models\Subject;
use App\Http\Controllers\SubjectRelationshipController;
use App\Http\Controllers\ProfessorController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\FAQController;
use App\Http\Controllers\CalificacionesController;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\BibleController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\AdminPeriodSubjectDashboardController;
use App\Http\Controllers\AdminSubjectEnrollmentOutcomeController;
use App\Http\Controllers\StudentGradesController;
use App\Http\Controllers\StudentTimelineController;
use App\Http\Controllers\AdminGraduatesOverviewController;
use App\Http\Controllers\AdminCoursePlanOverviewController;
use App\Http\Controllers\AdminPeriodHistoryController;
use App\Http\Controllers\HelpVideoController;
use App\Http\Controllers\CoursePlanController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\SchoolEventController;
use App\Http\Controllers\SchoolRegulationController;
use App\Http\Controllers\SchoolTermInfoController;
use App\Models\Period;
use App\Models\SchoolEvent;
use Illuminate\Support\Facades\Schema;
// Public Routes
Route::get('/', function () {
    $data = ['users' => User::all()];

    $user = Auth::user();
    if ($user && $user->isProfessor()) {
        $period = Period::active()->first();
        $subjects = collect();

        if ($period) {
            $relation = $user->subjects();
            if (Schema::hasColumn('subject_professor', 'period_id')) {
                $relation->wherePivot('period_id', $period->id);
            }
            $subjects = $relation->orderBy('subjects.name')->get();
        }

        $data['professorSubjects'] = $subjects;
        $data['activePeriod'] = $period;
    }

    if ($user && $user->isStudent()) {
        $period = Period::active()->first();
        $subjects = collect();

        if ($period) {
            $relation = $user->subjectsAsStudent();
            if (Schema::hasColumn('subject_student', 'period_id')) {
                $relation->wherePivot('period_id', $period->id);
            }
            $subjects = $relation->orderBy('subjects.name')->get();
        }

        $data['studentSubjects'] = $subjects;
    }

    $data['visibleEvents'] = collect();
    $data['pastEvents'] = collect();
    if (Schema::hasTable('school_events')) {
        $data['visibleEvents'] = SchoolEvent::visibleOrdered();
        if ($user && $user->is_admin) {
            $data['pastEvents'] = SchoolEvent::pastOrdered();
        }
    }

    return view('welcome', $data);
})->name('welcome');

Route::get('/about', function () {
    return view('about');
})->name('about');

// FAQ Routes
Route::get('/FAQ', [FAQController::class, 'index'])->name('FAQ');
Route::post('/FAQ', [FAQController::class, 'store'])->name('FAQ.store');
Route::get('/FAQ/{id}/edit', [FAQController::class, 'edit'])->name('FAQ.edit');
Route::put('/FAQ/{id}', [FAQController::class, 'update'])->name('FAQ.update');
Route::delete('/FAQ/{id}', [FAQController::class, 'destroy'])->name('FAQ.delete');

// Contact Routes
Route::get('/Contact/{name?}', [ContactController::class, 'show'])->name('Contact');
Route::get('/contact-forum', function () {
    $contactForum = App\Models\ContactForum::all();
    return view('contact-forum', ['contactForum' => $contactForum]);
})->name('contact-forum');
Route::post('/send-email', [ContactController::class, 'store'])->name('send-email');
Route::post('/contact-forum', [ContactController::class, 'store'])->name('contact-forum.store');

// Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->name('logout')
    ->middleware('auth');

// Protected Routes
Route::middleware(['auth'])->group(function () {
    // Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/{user}', [ProfileController::class, 'show'])->name('profile.public');

    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('usersAllShow');
    Route::post('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::put('/users/{id}', [UserController::class, 'edit'])->name('users.edit');
    Route::post('/users/{id}/delete', [UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/ayuda-videos', [HelpVideoController::class, 'index'])->name('help.videos');

    // Subject Routes
    Route::get('/subjects', [SubjectController::class, 'index'])->name('subjects.index');
    Route::get('/subjects/create', [SubjectController::class, 'create'])->name('subjects.create');
    Route::post('/subjects', [SubjectController::class, 'store'])->name('subjects.store');
    Route::get('/subjects/{subject}', [SubjectController::class, 'show'])->name('subjects.show');
    Route::get('/subjects/{subject}/edit', [SubjectController::class, 'edit'])->name('subjects.edit');
    Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->name('subjects.update');
    Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy'])->name('subjects.destroy');
    Route::get('/dashboard-cursos', function () {
        $subjects = Subject::query()
            ->orderBy('Nivel')
            ->orderBy('name')
            ->get();
        return view('subjects.dashboard_cursos', ['subjects' => $subjects]);
    })->name('dashboard_cursos');

    // Subject Relationships
    Route::post('/subjects/{subject}/assign-professor', [SubjectRelationshipController::class, 'assignProfessor'])->name('subjects.assign-professor');
    Route::delete('/subjects/{subject}/remove-professor/{professor}', [SubjectRelationshipController::class, 'removeProfessor'])->name('subjects.remove-professor');
    Route::post('/subjects/{subject}/enroll-student', [SubjectRelationshipController::class, 'enrollStudent'])->name('subjects.enroll-student');
    Route::delete('/subjects/{subject}/remove-student/{student}', [SubjectRelationshipController::class, 'removeStudent'])->name('subjects.remove-student');

    Route::get('/subjects/{subject}/course-plan/edit', [CoursePlanController::class, 'edit'])->name('course-plans.edit');
    Route::put('/subjects/{subject}/course-plan', [CoursePlanController::class, 'update'])->name('course-plans.update');
    Route::get('/subjects/{subject}/course-plan', [CoursePlanController::class, 'show'])->name('course-plans.show');

    // Professor Routes
    Route::get('/professors', [ProfessorController::class, 'index'])->name('professors.index');
    Route::get('/professors/{professor}/subjects', [ProfessorController::class, 'subjects'])->name('professors.subjects');
    Route::get('/professors/{professor}/students', [ProfessorController::class, 'students'])->name('professors.students');
    Route::post('/professors/{professor}/assign-student', [SubjectRelationshipController::class, 'assignStudentToProfessor'])->name('professors.assign-student');
    Route::delete('/professors/{professor}/remove-student/{student}', [SubjectRelationshipController::class, 'removeStudentFromProfessor'])->name('professors.remove-student');

    // Student Routes
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::post('/students/{student}/assign-subject', [StudentController::class, 'assignToSubject'])->name('students.assign-subject');
    Route::get('/students/{student}/subjects', [SubjectRelationshipController::class, 'getStudentSubjects'])->name('students.subjects');
    Route::get('/students/{student}/subjects/{subject}/history', [SubjectRelationshipController::class, 'showStudentSubjectHistory'])->name('students.subject-history');
    Route::get('/students/{student}/professors', [SubjectRelationshipController::class, 'getStudentProfessors'])->name('students.professors');

// Rutas de asistencia
Route::middleware(['auth'])->group(function () {
    Route::get('/attendance', [App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [App\Http\Controllers\AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/my-grades', [StudentGradesController::class, 'index'])->name('student.grades');
    Route::get('/mi-recorrido', [StudentTimelineController::class, 'index'])->name('student.timeline');

    Route::get('/ahorros', [SavingsController::class, 'index'])->name('savings.index');
    Route::post('/ahorros', [SavingsController::class, 'storeGoal'])->name('savings.store');
    Route::get('/ahorros/{goal}', [SavingsController::class, 'show'])->name('savings.show');
    Route::put('/ahorros/{goal}', [SavingsController::class, 'updateGoal'])->name('savings.update');
    Route::post('/ahorros/{goal}/contributions', [SavingsController::class, 'storeContribution'])->name('savings.contributions.store');
    Route::delete('/ahorros/{goal}/contributions/{contribution}', [SavingsController::class, 'destroyContribution'])->name('savings.contributions.destroy');

    Route::post('/eventos', [SchoolEventController::class, 'store'])->name('school-events.store');
    Route::put('/eventos/{event}', [SchoolEventController::class, 'update'])->name('school-events.update');
    Route::delete('/eventos/{event}', [SchoolEventController::class, 'destroy'])->name('school-events.destroy');
    Route::post('/eventos/{event}/feature', [SchoolEventController::class, 'feature'])->name('school-events.feature');

    Route::get('/reglamento', [SchoolRegulationController::class, 'index'])->name('regulations.index');
    Route::post('/reglamento', [SchoolRegulationController::class, 'store'])->name('regulations.store');
    Route::put('/reglamento/{regulation}', [SchoolRegulationController::class, 'update'])->name('regulations.update');
    Route::delete('/reglamento/{regulation}', [SchoolRegulationController::class, 'destroy'])->name('regulations.destroy');

    Route::get('/organizacion', [SchoolTermInfoController::class, 'index'])->name('term-info.index');
    Route::put('/organizacion/puntos/{milestone}', [SchoolTermInfoController::class, 'updateMilestone'])->name('term-info.milestones.update');
    Route::post('/organizacion/actividades', [SchoolTermInfoController::class, 'storeActivity'])->name('term-info.activities.store');
    Route::put('/organizacion/actividades/{activity}', [SchoolTermInfoController::class, 'updateActivity'])->name('term-info.activities.update');
    Route::delete('/organizacion/actividades/{activity}', [SchoolTermInfoController::class, 'destroyActivity'])->name('term-info.activities.destroy');
});

// Admin: Tablero por Periodo/Materia/Profesor (Asistencia + Calificaciones)
Route::get('/admin/period-subject-dashboard', [AdminPeriodSubjectDashboardController::class, 'index'])
    ->name('admin.period-subject-dashboard');
Route::post('/admin/period-subject-dashboard/attendance/save', [AdminPeriodSubjectDashboardController::class, 'saveAttendance'])
    ->name('admin.period-subject-dashboard.attendance.save');

Route::get('/admin/course-plans', [AdminCoursePlanOverviewController::class, 'index'])
    ->name('admin.course-plans.index');

Route::get('/admin/subject-enrollment-outcomes', [AdminSubjectEnrollmentOutcomeController::class, 'index'])
    ->name('admin.subject-enrollment-outcomes');
Route::post('/admin/subject-enrollment-outcomes', [AdminSubjectEnrollmentOutcomeController::class, 'update'])
    ->name('admin.subject-enrollment-outcomes.update');

Route::get('/admin/graduates-overview', [AdminGraduatesOverviewController::class, 'index'])
    ->name('admin.graduates-overview');
Route::post('/admin/graduates-overview/pass', [AdminGraduatesOverviewController::class, 'updatePass'])
    ->name('admin.graduates-overview.update-pass');

Route::get('/admin/period-history', [AdminPeriodHistoryController::class, 'index'])
    ->name('admin.period-history');
Route::post('/admin/period-history/update', [AdminPeriodHistoryController::class, 'updateCourse'])
    ->name('admin.period-history.update');

// Calificaciones
Route::get('/calificaciones', [CalificacionesController::class, 'index'])
->name('calificaciones.index');

Route::get('/calificaciones/create', [CalificacionesController::class, 'create'])
->name('calificaciones.create');

Route::post('/calificaciones', [CalificacionesController::class, 'store'])
->name('calificaciones.store');

});


// Bible Routes
Route::prefix('bible')->name('bible.')->group(function () {
    Route::get('/', [BibleController::class, 'index'])->name('index');
    Route::get('/books', [BibleController::class, 'books'])->name('books');
    Route::get('/book/{book}', [BibleController::class, 'book'])->name('book');
    Route::get('/chapter/{chapter}', [BibleController::class, 'chapter'])->name('chapter');
    Route::post('/chapter/{chapter}/mark-read', [BibleController::class, 'markChapterAsRead'])->name('mark-read');
    Route::delete('/chapter/{chapter}/mark-read', [BibleController::class, 'unmarkChapterAsRead'])->name('unmark-read');
    Route::get('/favorites', [BibleController::class, 'favorites'])->name('favorites');
    Route::post('/verse/{verse}/favorite', [BibleController::class, 'addToFavorites'])->name('add-favorite');
    Route::delete('/verse/{verse}/favorite', [BibleController::class, 'removeFromFavorites'])->name('remove-favorite');
    Route::get('/progress', [BibleController::class, 'progress'])->name('progress');
});

// Rutas para Sistema de Calificaciones
Route::prefix('grades')->name('grades.')->middleware('auth')->group(function () {
    // Rutas principales de calificaciones
    Route::get('/', [App\Http\Controllers\GradeController::class, 'index'])->name('index');
    Route::get('/subject/{subject}', [App\Http\Controllers\GradeController::class, 'show'])->name('show');

    // CRUD de calificaciones
    Route::post('/bulk', [App\Http\Controllers\GradeController::class, 'bulkStore'])->name('bulk');
    Route::post('/', [App\Http\Controllers\GradeController::class, 'store'])->name('store');
    Route::put('/{grade}', [App\Http\Controllers\GradeController::class, 'update'])->name('update');
    Route::delete('/{grade}', [App\Http\Controllers\GradeController::class, 'destroy'])->name('destroy');
    
    // Rutas para AJAX
    Route::get('/student-grades', [App\Http\Controllers\GradeController::class, 'getStudentGrades'])->name('student-grades');
    Route::get('/statistics', [App\Http\Controllers\GradeController::class, 'getStatistics'])->name('statistics');
    
    // Exportar calificaciones
    Route::get('/export/pdf', [App\Http\Controllers\GradeController::class, 'exportPdf'])->name('export.pdf');
});

// Rutas para Configuración de Calificaciones
Route::prefix('grade-settings')->name('grade-settings.')->middleware('auth')->group(function () {
    Route::get('/subject/{subject}', [App\Http\Controllers\GradeSettingController::class, 'index'])->name('index');
    Route::post('/', [App\Http\Controllers\GradeSettingController::class, 'store'])->name('store');
    Route::put('/{gradeSetting}', [App\Http\Controllers\GradeSettingController::class, 'update'])->name('update');
    Route::delete('/{gradeSetting}', [App\Http\Controllers\GradeSettingController::class, 'destroy'])->name('destroy');
});

// Rutas para Reportes de Calificaciones
Route::prefix('grade-reports')->name('grade-reports.')->middleware('auth')->group(function () {
    Route::get('/', [App\Http\Controllers\GradeReportController::class, 'index'])->name('index');
    Route::get('/generate', [App\Http\Controllers\GradeReportController::class, 'generate'])->name('generate');
    Route::get('/show', [App\Http\Controllers\GradeReportController::class, 'show'])->name('show');
});


Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
Route::post('/periods/{period}/set-active', [PeriodController::class, 'setActive'])->name('periods.set-active');
Route::post('/periods/{period}/lock', [PeriodController::class, 'lock'])->name('periods.lock');

require __DIR__.'/auth.php';
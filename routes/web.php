<?php

use App\Http\Controllers\Admin\MatrixController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Staff\QuestionController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\StimulusController;
use App\Http\Controllers\Staff\StudentController;
use App\Http\Controllers\Staff\UploadController;
use App\Http\Controllers\Student\AttemptController;
use App\Http\Controllers\Student\StudentHomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/akun/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/akun/password', [AuthController::class, 'updatePassword'])->name('password.update');

    /* ---------------- Admin + Tentor ---------------- */
    Route::middleware('role:admin,tentor')->prefix('kelola')->group(function () {
        Route::get('/', [HomeController::class, 'staff'])->name('staff.dashboard');

        Route::get('soal/import', [QuestionController::class, 'importForm'])->name('questions.import');
        Route::post('soal/import', [QuestionController::class, 'import'])->name('questions.import.store');
        Route::get('soal/import/template', [QuestionController::class, 'template'])->name('questions.template');
        Route::get('soal/terpakai', [QuestionController::class, 'used'])->name('questions.used');
        Route::resource('soal', QuestionController::class)->parameters(['soal' => 'question'])->names('questions')->except('show');
        Route::get('soal/{question}', [QuestionController::class, 'show'])->name('questions.show');
        Route::resource('stimulus', StimulusController::class)->parameters(['stimulus' => 'stimulus'])->names('stimuli')->except('show');
        Route::post('upload/gambar', [UploadController::class, 'image'])->name('upload.image');

        Route::get('paket', [PackageController::class, 'index'])->name('packages.index');
        Route::get('paket/{package}/hasil', [ReportController::class, 'package'])->name('reports.package');
        Route::get('paket/{package}/analisis-butir', [ReportController::class, 'items'])->name('reports.items');
        Route::get('paket/{package}/ekspor', [ReportController::class, 'export'])->name('reports.export');
        Route::post('paket/{package}/pembahasan', [PackageController::class, 'toggleExplanation'])->name('packages.explanation');
        Route::get('sesi/{attempt}', [ReportController::class, 'attempt'])->name('reports.attempt');
        Route::get('sesi/{attempt}/pdf', [ReportController::class, 'attemptPdf'])->name('reports.attempt.pdf');

        Route::get('siswa', [StudentController::class, 'index'])->name('students.index');
        Route::get('siswa/{user}', [StudentController::class, 'show'])->name('students.show');
        Route::post('siswa/{user}/reset-password', [StudentController::class, 'resetPassword'])->name('students.reset');
    });

    /* ---------------- Admin saja ---------------- */
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('pengguna/import', [UserController::class, 'importForm'])->name('users.import');
        Route::post('pengguna/import', [UserController::class, 'import'])->name('users.import.store');
        Route::get('pengguna/import/template', [UserController::class, 'template'])->name('users.template');
        Route::resource('pengguna', UserController::class)->parameters(['pengguna' => 'user'])->names('users')->except('show');

        Route::get('cek-sistem', [\App\Http\Controllers\Admin\SystemController::class, 'index'])->name('system.index');

        Route::get('matriks', [MatrixController::class, 'index'])->name('matrix.index');
        Route::post('matriks/materi', [MatrixController::class, 'storeTopic'])->name('matrix.topic.store');
        Route::put('matriks/materi/{topic}', [MatrixController::class, 'updateTopic'])->name('matrix.topic.update');
        Route::delete('matriks/materi/{topic}', [MatrixController::class, 'destroyTopic'])->name('matrix.topic.destroy');
        Route::post('matriks/materi/{topic}/sub', [MatrixController::class, 'storeSubtopic'])->name('matrix.subtopic.store');
        Route::put('matriks/sub/{subtopic}', [MatrixController::class, 'updateSubtopic'])->name('matrix.subtopic.update');
        Route::delete('matriks/sub/{subtopic}', [MatrixController::class, 'destroySubtopic'])->name('matrix.subtopic.destroy');

        Route::get('paket/baru', [PackageController::class, 'create'])->name('packages.create');
        Route::post('paket', [PackageController::class, 'store'])->name('packages.store');
        Route::get('paket/{package}/ubah', [PackageController::class, 'edit'])->name('packages.edit');
        Route::put('paket/{package}', [PackageController::class, 'update'])->name('packages.update');
        Route::delete('paket/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
        Route::get('paket/{package}/soal', [PackageController::class, 'questions'])->name('packages.questions');
        Route::put('paket/{package}/soal', [PackageController::class, 'syncQuestions'])->name('packages.questions.sync');
        Route::get('paket/{package}/peserta', [PackageController::class, 'students'])->name('packages.students');
        Route::put('paket/{package}/peserta', [PackageController::class, 'syncStudents'])->name('packages.students.sync');
    });

    /* ---------------- Siswa ---------------- */
    Route::middleware('role:siswa')->group(function () {
        Route::get('beranda', [StudentHomeController::class, 'index'])->name('student.home');
        Route::get('perkembangan', [StudentHomeController::class, 'progress'])->name('student.progress');
        Route::get('ujian/{package}', [AttemptController::class, 'show'])->name('exam.show');
        Route::post('ujian/{package}/mulai', [AttemptController::class, 'start'])->name('exam.start');
        Route::get('sesi-ujian/{attempt}', [AttemptController::class, 'take'])->name('exam.take');
        Route::post('sesi-ujian/{attempt}/jawab', [AttemptController::class, 'answer'])->name('exam.answer')->middleware('throttle:240,1');
        Route::get('sesi-ujian/{attempt}/ping', [AttemptController::class, 'ping'])->name('exam.ping');
        Route::post('sesi-ujian/{attempt}/selesai', [AttemptController::class, 'submit'])->name('exam.submit');
        Route::get('hasil/{attempt}', [AttemptController::class, 'result'])->name('exam.result');
        Route::get('hasil/{attempt}/pdf', [AttemptController::class, 'pdf'])->name('exam.pdf');
    });
});

<?php

use App\Http\Controllers\StudentController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\HardcopyRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth','student'])->prefix('student')->group(function () {
    Route::get('dashboard',[StudentController::class,'dashboard'])->name('student.dashboard');
    Route::get('profile',[StudentController::class,'profile'])->name('student.profile');
    Route::get('profile/photo',[StudentController::class,'photo']);
    Route::get('profile/edit',[StudentController::class,'editProfile']);
    Route::patch('profile',[StudentController::class,'updateProfile']);
    Route::get('courses',[StudentController::class,'courses']);
    Route::get('apply-new-course',[StudentController::class,'apply']);
    Route::post('apply-new-course',[StudentController::class,'enroll'])->middleware('throttle:10,1');
    Route::get('courses/{enrollment}',[StudentController::class,'course']);
    Route::get('courses/{enrollment}/subjects',[StudentController::class,'subjects']);
    Route::get('courses/{enrollment}/subjects/{subject}',[StudentController::class,'subject']);
    Route::get('courses/{enrollment}/subjects/{subject}/html-content',[StudentController::class,'subjectHtml'])->name('student.subject.html');
    Route::get('courses/{enrollment}/subjects/{subject}/pdf',[StudentController::class,'pdf']);
    Route::get('exams',[StudentController::class,'exams']);
    Route::get('courses/{enrollment}/exams',[StudentController::class,'courseExams']);
    Route::get('courses/{enrollment}/exams/{subject}',[ExamController::class,'show']);
    Route::post('courses/{enrollment}/exams/{subject}/start',[ExamController::class,'start'])->middleware('throttle:30,1');
    Route::post('courses/{enrollment}/exams/{subject}/submit',[ExamController::class,'submit'])->middleware('throttle:20,1');
    Route::get('results',[StudentController::class,'results']);
    Route::get('results/{enrollment}',[StudentController::class,'result']);
    Route::get('results/{enrollment}/{type}',[DocumentController::class,'download'])->where('type','marksheet|certificate');
    Route::get('payments',[StudentController::class,'payments']);
    Route::get('payments/{enrollment}',[StudentController::class,'payment'])->whereNumber('enrollment');
    Route::get('results/{enrollment}/hardcopy', [HardcopyRequestController::class, 'show'])->name('student.hardcopy.show');
    Route::post('results/{enrollment}/hardcopy', [HardcopyRequestController::class, 'save'])->name('student.hardcopy.store');
    Route::patch('results/{enrollment}/hardcopy', [HardcopyRequestController::class, 'save'])->name('student.hardcopy.update');
});

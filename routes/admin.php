<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\HardcopyRequestController;
use App\Http\Controllers\LeadController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(['auth', 'staff'])->group(function () {
    Route::get('/subjects/{subject}/html-content', function (\Illuminate\Http\Request $request, \App\Models\Subject $subject) {
        abort_unless($request->user()->canAccess('subjects.view'), 403);
        abort_unless($subject->content_mode === 'html', 404);
        return response(\App\Services\Html::courseDocument($subject->content ?? ''))
            ->header('Content-Type', 'text/html; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    })->whereNumber('subject')->name('admin.subject.html');
    Route::post('/course-editor-upload', [AdminController::class, 'editorUpload'])->name('admin.course.editor-upload');
    Route::get('/course-editor-frame', function (\Illuminate\Http\Request $request) {
        abort_unless(collect(['courses.add','courses.edit','subjects.add','subjects.edit','pages.add','pages.edit'])->contains(fn($permission)=>$request->user()->canAccess($permission)), 403);
        return response('<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"></head><body></body></html>')
            ->header('Content-Type', 'text/html; charset=UTF-8');
    })->name('admin.course.editor-frame');
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::prefix('leads')->name('admin.leads.')->group(function () {
        Route::get('/daily-operations', [LeadController::class, 'dailyOperations'])->middleware('permission:daily-operations.view')->name('daily.index');
        Route::get('/daily-operations/create', [LeadController::class, 'createCall'])->middleware('permission:daily-operations.add')->name('daily.create');
        Route::post('/daily-operations', [LeadController::class, 'saveCall'])->middleware('permission:daily-operations.add')->name('daily.store');
        Route::get('/daily-operations/{call}', [LeadController::class, 'showCall'])->middleware('permission:daily-operations.view')->whereNumber('call')->name('daily.show');
        Route::get('/daily-operations/{call}/edit', [LeadController::class, 'editCall'])->middleware('permission:daily-operations.edit')->whereNumber('call')->name('daily.edit');
        Route::patch('/daily-operations/{call}', [LeadController::class, 'saveCall'])->middleware('permission:daily-operations.edit')->whereNumber('call')->name('daily.update');
        Route::get('/form-leads', [LeadController::class, 'formLeads'])->middleware('permission:form-leads.view')->name('form.index');
        Route::patch('/form-leads/{lead}', [LeadController::class, 'updateFormLead'])->middleware('permission:form-leads.edit')->whereNumber('lead')->name('form.update');
    });
    Route::get('/students/{student}/files/{document}', [AdminController::class, 'studentFile'])->whereNumber('student')->where('document','photo|signature|qualification')->name('admin.students.file');
    foreach(['students','enrollments'] as $resource)Route::patch('/'.$resource.'/{record}/status',[AdminController::class,'changeStatus'])->whereNumber('record')->defaults('resource',$resource);
    foreach (AdminController::resourcePaths() as $resource => $path) {
        Route::get('/'.$path, [AdminController::class, 'index'])->defaults('resource', $resource)->name('admin.'.$resource.'.index');
        Route::get('/'.$path.'/create', [AdminController::class, 'create'])->defaults('resource', $resource)->name('admin.'.$resource.'.create');
        Route::post('/'.$path, [AdminController::class, 'store'])->defaults('resource', $resource);
        Route::get('/'.$path.'/{record}/edit', [AdminController::class, 'edit'])->whereNumber('record')->defaults('resource', $resource);
        Route::get('/'.$path.'/{record}', [AdminController::class, 'show'])->whereNumber('record')->defaults('resource', $resource);
        Route::patch('/'.$path.'/{record}', [AdminController::class, 'update'])->whereNumber('record')->defaults('resource', $resource);
        Route::patch('/'.$path.'/{record}/archive', [AdminController::class, 'archive'])->whereNumber('record')->defaults('resource', $resource);
        Route::delete('/'.$path.'/{record}', [AdminController::class, 'destroy'])->whereNumber('record')->defaults('resource', $resource);
    }
    Route::get('/courses/{course}/subjects', [AdminController::class, 'index'])->defaults('resource', 'subjects');
    Route::get('/courses/{course}/subjects/create', [AdminController::class, 'create'])->defaults('resource', 'subjects');
    Route::post('/courses/{course}/subjects', [AdminController::class, 'store'])->defaults('resource', 'subjects');
    Route::get('/courses/{course}/subjects/{record}', [AdminController::class, 'show'])->whereNumber('record')->defaults('resource','subjects');
    Route::get('/courses/{course}/subjects/{record}/edit', [AdminController::class, 'edit'])->whereNumber('record')->defaults('resource','subjects');
    Route::patch('/courses/{course}/subjects/{record}', [AdminController::class, 'update'])->whereNumber('record')->defaults('resource','subjects');
    Route::delete('/courses/{course}/subjects/{record}', [AdminController::class, 'destroy'])->whereNumber('record')->defaults('resource','subjects');
    Route::get('/subjects/{subject}/questions', [AdminController::class, 'index'])->defaults('resource', 'questions');
    Route::get('/subjects/{subject}/questions/create', [AdminController::class, 'create'])->defaults('resource', 'questions');
    Route::post('/subjects/{subject}/questions', [AdminController::class, 'store'])->defaults('resource', 'questions');
    Route::get('/subjects/{subject}/questions/{record}', [AdminController::class, 'show'])->whereNumber('record')->defaults('resource','questions');
    Route::get('/subjects/{subject}/questions/{record}/edit', [AdminController::class, 'edit'])->whereNumber('record')->defaults('resource','questions');
    Route::patch('/subjects/{subject}/questions/{record}', [AdminController::class, 'update'])->whereNumber('record')->defaults('resource','questions');
    Route::delete('/subjects/{subject}/questions/{record}', [AdminController::class, 'destroy'])->whereNumber('record')->defaults('resource','questions');
    Route::get('/courses/{course}/preview', [\App\Http\Controllers\PublicController::class, 'preview']);
    Route::get('/homepage-sections', [AdminController::class, 'index'])->defaults('resource', 'homepage-sections');
    Route::get('/homepage-sections/{record}/edit', [AdminController::class, 'edit'])->defaults('resource', 'homepage-sections');
    Route::patch('/homepage-sections/{record}', [AdminController::class, 'update'])->defaults('resource', 'homepage-sections');
    Route::get('/gallery-albums/{album}/images', [AdminController::class, 'galleryImages']);
    Route::post('/gallery-albums/{album}/images', [AdminController::class, 'galleryImages']);
    Route::get('/gallery-albums/{album}/images/create', [AdminController::class, 'galleryImages']);
    Route::get('/gallery-albums/{album}/images/{image}', [AdminController::class, 'galleryImages'])->whereNumber('image');
    Route::get('/gallery-albums/{album}/images/{image}/edit', [AdminController::class, 'galleryImages'])->whereNumber('image');
    Route::patch('/gallery-albums/{album}/images/{image}', [AdminController::class, 'galleryImages'])->whereNumber('image');
    Route::delete('/gallery-albums/{album}/images/{image}', [AdminController::class, 'deleteGalleryImage']);
    foreach (['payments', 'exam-attempts', 'results', 'documents', 'audit-logs', 'mail-deliveries'] as $operation) {
        Route::get('/'.$operation, [AdminController::class, 'operations'])->defaults('operation', $operation);
        Route::delete('/'.$operation.'/{record}', [AdminController::class, 'destroyOperation'])->whereNumber('record')->defaults('operation', $operation);
        Route::get('/'.$operation.'/{record}', [AdminController::class, 'operationShow'])->whereNumber('record')->defaults('operation', $operation);
    }
    Route::get('/results/{enrollment}/subjects/{subject}/edit', [AdminController::class, 'editMarks']);
    Route::patch('/results/{enrollment}/subjects/{subject}', [AdminController::class, 'updateMarks']);
    Route::post('/results/{enrollment}/regenerate-documents', [AdminController::class, 'regenerate']);
    Route::get('/documents/{document}/download/{variant?}', [AdminController::class, 'downloadDocument'])->where('variant', 'original|provisional');
    Route::post('/documents/{document}/send-email', [AdminController::class, 'sendDocument']);
    Route::post('/mail-deliveries/{delivery}/retry', [AdminController::class, 'retryMail']);
    Route::get('/document-templates', [AdminController::class, 'documentTemplates']);
    Route::get('/document-templates/{template}/edit', [AdminController::class, 'documentTemplates']);
    Route::patch('/document-templates/{template}', [AdminController::class, 'documentTemplates']);
    Route::get('/permissions', [AdminController::class, 'permissions']);
    Route::get('/settings/{group}', [AdminController::class, 'settings']);
    Route::patch('/settings/{group}', [AdminController::class, 'settings']);
    Route::post('/settings/mail/test', [AdminController::class, 'testMail']);
    foreach (['leads/daily-operations'=>'daily-operations','leads/form-leads'=>'form-leads','hardcopy-requests'=>'hardcopy-requests'] as $path=>$module) {
        Route::delete('/'.$path.'/{record}', [AdminController::class, 'deleteListedRecord'])->whereNumber('record')->defaults('deleteModule',$module);
    }
    Route::delete('/media/{filename}', [AdminController::class, 'deleteMedia'])->where('filename','[A-Za-z0-9][A-Za-z0-9._-]*');
    Route::get('/media', [AdminController::class, 'media']);
    Route::post('/media', [AdminController::class, 'media']);
    Route::get('/profile', [AdminController::class, 'profile']);
    Route::patch('/profile', [AdminController::class, 'profile']);
    Route::prefix('hardcopy-requests')->name('admin.hardcopy.')->group(function () {
        Route::get('/', [HardcopyRequestController::class, 'index'])->middleware('permission:hardcopy-requests.view')->name('index');
        Route::get('/{hardcopy}', [HardcopyRequestController::class, 'review'])->middleware('permission:hardcopy-requests.view')->whereNumber('hardcopy')->name('review');
        Route::patch('/{hardcopy}', [HardcopyRequestController::class, 'update'])->middleware('permission:hardcopy-requests.edit')->whereNumber('hardcopy')->name('update');
    });
});

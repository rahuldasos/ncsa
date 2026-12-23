<?php

use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('public.home');
Route::get('/courses', [PublicController::class, 'courses'])->name('public.courses');
Route::get('/courses/{course}/html-content', [PublicController::class, 'courseHtml'])->whereNumber('course')->name('public.course.html');
Route::get('/courses/{slug}', [PublicController::class, 'course'])->name('public.course');
Route::get('/course-categories', [PublicController::class, 'categories'])->name('public.categories');
Route::get('/course-categories/{slug}', [PublicController::class, 'courses'])->name('public.category');
foreach (\App\Support\PageUrls::BUILT_IN_SLUGS as $pageSlug) {
    Route::get('/'.$pageSlug, [PublicController::class, 'page'])->defaults('page_slug', $pageSlug)->name('public.page.'.$pageSlug);
}
Route::get('/pages/{page}/html-content', [PublicController::class, 'pageHtml'])->whereNumber('page')->name('public.page.html');
Route::get('/pages/{slug}', [PublicController::class, 'page'])->name('public.page.legacy');
foreach (['notices'=>'notice','jobs'=>'job','gallery'=>'gallery','team'=>'team','faculty'=>'faculty','faqs'=>'faq','downloads'=>'download'] as $path=>$type) {
    Route::get('/'.$path, [PublicController::class, 'entries'])->defaults('type', $type)->name('public.'.$path);
    if (in_array($type, ['notice','job','gallery'])) Route::get('/'.$path.'/{slug}', [PublicController::class, 'entry'])->defaults('type', $type)->name('public.'.$type.'.show');
}
Route::get('/contact-us', [PublicController::class, 'contact'])->name('public.contact');
Route::post('/enquiries', [PublicController::class, 'enquiry'])->middleware('throttle:5,1')->name('public.enquiry');
Route::get('/verify', [PublicController::class, 'verify'])->name('public.verify');
Route::get('/verify/{type}', [PublicController::class, 'verify'])->where('type','marksheet|certificate|admission')->name('public.verify.document');
Route::post('/verify/{type}', [PublicController::class, 'verify'])->where('type','marksheet|certificate|admission')->middleware('throttle:document-verification');
Route::get('/sample-{type}', [PublicController::class, 'sample'])->where('type','marksheet|certificate')->name('public.sample');
Route::get('/downloads/files/{entry}', [PublicController::class, 'resourceDownload'])->name('public.download.file');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [PublicController::class, 'robots'])->name('public.robots');
// Keep custom pages last so application routes retain priority.
Route::get('/{slug}', [PublicController::class, 'page'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('public.page');

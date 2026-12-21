<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController,RegistrationController,PaymentController};
Route::middleware('guest')->group(function(){
 Route::get('/login',[AuthController::class,'loginForm'])->name('login');
 Route::post('/login',[AuthController::class,'login'])->middleware('throttle:8,1');
 Route::get('/forgot-password',[AuthController::class,'forgotForm'])->name('password.request');
 Route::post('/forgot-password',[AuthController::class,'forgot'])->middleware('throttle:3,10');
 Route::get('/reset-password/{token}',[AuthController::class,'resetForm'])->name('password.reset');
 Route::post('/reset-password',[AuthController::class,'reset'])->middleware('throttle:5,10');
});
Route::get('/student',[RegistrationController::class,'form']);
Route::post('/student',[RegistrationController::class,'register'])->middleware('throttle:5,10');
Route::middleware('auth')->group(function(){
 Route::post('/logout',[AuthController::class,'logout'])->name('logout');
 Route::get('/change-password',[AuthController::class,'changeForm']);
 Route::post('/change-password',[AuthController::class,'change'])->middleware('throttle:5,10');
 Route::get('/student/registration-success',[RegistrationController::class,'success']);
 Route::middleware('student')->group(function(){
  Route::post('/student/payments/{enrollment}/order',[PaymentController::class,'order'])->middleware('throttle:10,1');
  Route::post('/student/payments/razorpay/verify',[PaymentController::class,'verify'])->middleware('throttle:20,1');
  Route::get('/student/payments/{enrollment}/status',[PaymentController::class,'status']);
  Route::get('/student/payments/receipts/{payment}',[PaymentController::class,'receipt']);
 });
});
Route::post('/payments/razorpay/webhook',[PaymentController::class,'webhook'])->middleware('throttle:120,1');
foreach(['student','admin','public'] as$file)if(is_file(__DIR__."/$file.php"))require __DIR__."/$file.php";

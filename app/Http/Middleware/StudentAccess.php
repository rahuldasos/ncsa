<?php
namespace App\Http\Middleware;
class StudentAccess {public function handle($request,\Closure $next){return app(AccessControl::class)->handle($request,$next,'student');}}

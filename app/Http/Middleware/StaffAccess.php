<?php
namespace App\Http\Middleware;
class StaffAccess {public function handle($request,\Closure $next){return app(AccessControl::class)->handle($request,$next,'staff');}}

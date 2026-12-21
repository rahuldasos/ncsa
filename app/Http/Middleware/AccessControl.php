<?php
namespace App\Http\Middleware;
use Closure;
class AccessControl {
 public function handle($request,Closure $next,$access=null){$user=$request->user();abort_unless($user&&$user->is_active,403);if($access==='student')abort_unless($user->is_student,403);elseif($access==='staff')abort_unless($user->isStaff(),403);else abort_unless($user->canAccess($access),403);return $next($request);}
}

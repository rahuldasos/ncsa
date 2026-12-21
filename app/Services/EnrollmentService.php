<?php
namespace App\Services;
use App\Models\{User,Course,Enrollment};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class EnrollmentService {
 public function create(User $user,Course $course,string $country):Enrollment {
  return DB::transaction(function()use($user,$course,$country){User::whereKey($user->id)->lockForUpdate()->firstOrFail();$existing=Enrollment::where('user_id',$user->id)->where('course_id',$course->id)->first();if($existing)return $existing;
   if(!$course->is_published||!$course->enrollment_enabled)throw ValidationException::withMessages(['course_id'=>'Enrollment opens after this curriculum has been approved.']);
   $country=strtoupper($country);$currency=$country==='IN'?'INR':'USD';$amount=$currency==='INR'?$course->price_inr:$course->price_usd;
   if($amount===null||$amount<=0)throw ValidationException::withMessages(['course_id'=>'The applicable course price is not available yet. Please contact the academy.']);
   $snapshot=app(AcademicService::class)->captureSnapshot($course);
   $enrollment=Enrollment::create(['user_id'=>$user->id,'course_id'=>$course->id,'registration_number'=>Enrollment::generateRegistrationNumber(),'status'=>'pending','amount'=>$amount,'currency'=>$currency,'country'=>$country,'course_snapshot'=>$snapshot]);Audit::record('enrollment.created',$enrollment,[],['status'=>'pending','currency'=>$currency,'amount'=>$amount]);return $enrollment;
  });
 }
}

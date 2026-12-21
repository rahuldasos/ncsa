<?php
namespace App\Services;
use App\Models\AuditLog;
class Audit {public static function record($action,$model=null,$before=[],$after=[]){$redact=function($a){foreach(['password','remember_token','razorpay_key_secret','razorpay_webhook_secret','smtp_password','run_token','correct_option'] as $key)if(array_key_exists($key,$a))$a[$key]='[redacted]';return $a;};return AuditLog::create(['user_id'=>auth()->id(),'action'=>$action,'subject_type'=>$model?get_class($model):null,'subject_id'=>$model?$model->getKey():null,'before'=>$redact($before),'after'=>$redact($after),'ip'=>app()->runningInConsole()?null:request()->ip()]);}}

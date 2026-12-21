<?php

namespace App\Support;

use App\Models\{User,Category,Course,Subject,Enrollment};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AdminDisplay
{
    public static function countries(): array
    {
        static $cached;
        if ($cached !== null) return $cached;
        $countries = ['IN'=>'India','US'=>'United States','GB'=>'United Kingdom','NP'=>'Nepal','BD'=>'Bangladesh','AE'=>'United Arab Emirates','CA'=>'Canada','AU'=>'Australia','LK'=>'Sri Lanka','PK'=>'Pakistan','SA'=>'Saudi Arabia','DE'=>'Germany','FR'=>'France','SG'=>'Singapore','NZ'=>'New Zealand','ZA'=>'South Africa','MY'=>'Malaysia','PH'=>'Philippines','ID'=>'Indonesia','JP'=>'Japan','CN'=>'China'];
        if (class_exists('ResourceBundle')) {
            foreach (\ResourceBundle::create('en', 'ICUDATA-region')->get('Countries') as $code=>$name) {
                if (strlen($code)===2 && !in_array($code,['EU','UN','ZZ','QO','XA','XB'])) $countries[$code]=$name;
            }
        }
        asort($countries);
        return $cached=$countries;
    }

    public static function country(?string $code): string
    {
        return self::countries()[strtoupper($code ?? '')] ?? ($code ?: 'Not provided');
    }

    public static function label(string $key): string
    {
        return ['registration_number'=>'Registration Number','student_name'=>'Student / account','course_name'=>'Course','user_id'=>'Student / account','course_id'=>'Course','category_id'=>'Category','subject_id'=>'Subject','enrollment_id'=>'Registration / student','published_by'=>'Published by','recorded_by'=>'Recorded by','subject_type'=>'Record type','is_active'=>'Account status','is_published'=>'Published','created_at'=>'Created on','updated_at'=>'Last updated','profile'=>'Personal details','dob'=>'Date of birth','country_code'=>'Calling code','father_name'=>"Father’s name",'mother_name'=>"Mother’s name",'price_inr'=>'Fee (INR)','price_usd'=>'Fee (USD)','payment_id'=>'Gateway payment reference','order_id'=>'Gateway order reference','reference'=>'Payment / receipt reference','method'=>'Payment method','mode'=>'Gateway environment','is_manual'=>'Entered by administrator','paid_at'=>'Payment date','blocked_from_status'=>'Status before blocking','notes'=>'Notes','before'=>'Previous details','after'=>'Updated details'][$key] ?? Str::headline($key);
    }

    public static function value(Model $record, string $key, $value = null): string
    {
        if($record instanceof \App\Models\ExamAttempt && in_array($key,['registration_number','student_name','course_name'])){
            return match($key){
                'registration_number'=>$record->enrollment?->registration_number??'Not provided',
                'student_name'=>$record->enrollment?->user?->name??'Student unavailable',
                'course_name'=>$record->enrollment?->course_snapshot['name']??$record->enrollment?->course?->name??'Course unavailable',
            };
        }
        $value = func_num_args() > 2 ? $value : $record->getAttribute($key);
        if ($value === null || $value === '') return 'Not provided';
        $references = ['user_id'=>[User::class,'name','user'], 'published_by'=>[User::class,'name','author'], 'recorded_by'=>[User::class,'name','recorder'], 'course_id'=>[Course::class,'name','course'], 'category_id'=>[Category::class,'name','category'], 'subject_id'=>[Subject::class,'title','subject'], 'enrollment_id'=>[Enrollment::class,'registration_number','enrollment']];
        if (isset($references[$key])) {
            if ($key==='subject_id' && $record instanceof \App\Models\AuditLog) {
                $class=$record->subject_type;
                $allowed=[User::class,Category::class,Course::class,Subject::class,Enrollment::class,\App\Models\ContentEntry::class,\App\Models\Role::class,\App\Models\Question::class,\App\Models\Payment::class,\App\Models\Document::class,\App\Models\ExamAttempt::class];
                $related=in_array($class,$allowed,true)?$class::find($value):null;
                return $related ? self::title($related) : 'Record no longer available';
            }
            [$class,$field,$relation]=$references[$key];
            $related=$record->getAttribute($key)===$value && method_exists($record,$relation) ? $record->{$relation} : $class::find($value);
            if (!$related) return 'Record no longer available';
            return $key==='enrollment_id' ? $related->registration_number.' · '.($related->user?->name ?? 'Student unavailable') : (string)$related->{$field};
        }
        if ($key==='id' || (str_ends_with($key,'_id') && !in_array($key,['payment_id','order_id']))) return 'Not available';
        if ($key==='country') return self::country($value);
        if ($key==='is_active') return $value ? 'Active' : ($record instanceof User && $record->is_student ? 'Suspended' : 'Inactive');
        if ($key==='subject_type') return Str::headline(class_basename($value));
        if ($value instanceof \DateTimeInterface) return $value->format('d M Y, h:i A');
        if (is_bool($value)) return $value ? 'Yes' : 'No';
        if (in_array($key,['document_ids','role_ids']) && is_array($value)) {
            $class=$key==='document_ids'?\App\Models\Document::class:\App\Models\Role::class;
            $column=$key==='document_ids'?'serial':'name';
            return $class::whereIn('id',$value)->pluck($column)->join(', ') ?: 'Records no longer available';
        }
        if (is_array($value)) {
            $lines=[];
            foreach ($value as $name=>$item) {
                if (in_array($name,['id','password','remember_token','run_token','correct_option','question_snapshot','answers'],true) || str_ends_with((string)$name,'_path')) continue;
                $lines[]=(is_numeric($name)?'':self::label($name).': ').self::value($record,(string)$name,$item);
            }
            return implode("\n", $lines) ?: 'Not provided';
        }
        if (in_array($key,['amount','price_inr','price_usd','obtained_marks','total_marks'])) return number_format((float)$value,2);
        if ($key==='status' && $record instanceof \App\Models\Payment) {
            if ($value==='captured' && !empty($record->metadata['exclude_from_balance'])) return 'Received — needs review';
            if ($value==='captured' && !empty($record->metadata['partial_payment'])) return 'Partial payment';
            return ['created'=>'Pending','captured'=>'Paid','failed'=>'Failed','refunded'=>'Refunded'][$value] ?? Str::headline($value);
        }
        if (in_array($key,['status','blocked_from_status']) && $record instanceof Enrollment && $value==='suspended') return 'Blocked';
        if ($key==='status') return Str::headline($value);
        if ($key==='method') return ['cash'=>'Cash','online'=>'Online payment','upi'=>'UPI','bank_transfer'=>'Bank transfer','cheque'=>'Cheque','card'=>'Card','other'=>'Other'][$value] ?? Str::headline($value);
        if ($key==='mode') return $value==='manual'?'Manual entry':Str::headline($value);
        if ($key==='action') return Str::headline(str_replace('.',' ',$value));
        if ($key==='correct_option') return 'Option '.(['A','B','C','D'][(int)$value] ?? 'Not provided');
        return strip_tags((string)$value);
    }

    public static function details(Model $record): array
    {
        $hidden=['id','password','remember_token','image','content','content_mode','description','course_snapshot','run_token','payload','question_snapshot','answers','snapshot','photo_path','signature_path','qualification_path'];
        $details=[];
        foreach ($record->attributesToArray() as $key=>$value) {
            if($record instanceof \App\Models\Document && $key==='revision')continue;
            if (str_ends_with($key,'_id') && !in_array($key,['user_id','course_id','category_id','subject_id','enrollment_id','payment_id','order_id'])) continue;
            if (!in_array($key,$hidden) && !str_ends_with($key,'_path')) $details[self::label($key)]=self::value($record,$key,$record->getAttribute($key));
        }
        return $details;
    }

    public static function title(Model $record): string
    {
        if ($record instanceof \App\Models\ExamAttempt) return ($record->subject?->title??'Exam attempt').' · '.($record->enrollment?->user?->name??'Student unavailable');
        if ($record instanceof \App\Models\Payment) return 'Payment for '.($record->user?->name ?? 'student');
        if ($record instanceof \App\Models\Question) return Str::limit($record->text,80);
        return $record->name ?? $record->title ?? $record->registration_number ?? $record->serial ?? $record->subject ?? 'Activity details';
    }
}

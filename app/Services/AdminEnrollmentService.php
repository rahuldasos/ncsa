<?php

namespace App\Services;

use App\Models\{Enrollment,User,Course,Payment};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminEnrollmentService
{
    public function save(Enrollment $enrollment, array $data, bool $managePayments): Enrollment
    {
        return DB::transaction(function()use($enrollment,$data,$managePayments){
            $editing=$enrollment->exists;
            if($editing)$enrollment=Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
            $receivedPaymentBefore = $editing && $enrollment->canAccessLearning() && $enrollment->paidAmount() > 0;
            $records = collect($data['payments'] ?? [])->push($data['new_payment'] ?? []);
            if ($managePayments && $data['status'] === 'pending' && $records->contains('status', 'partial')) {
                $data['status'] = 'enrolled';
            }
            $student=User::where('is_student',true)->findOrFail($data['user_id']);
            // Serializes duplicate enrollment creation and transfers for this student.
            User::whereKey($student->id)->lockForUpdate()->firstOrFail();
            $course=Course::findOrFail($data['course_id']);
            if(Enrollment::where('user_id',$student->id)->where('course_id',$course->id)->when($editing,fn($q)=>$q->where('id','!=',$enrollment->id))->exists())$this->error('course_id','This student already has an enrollment for the selected course. Open that enrollment instead.');
            $before=$editing?$enrollment->getAttributes():[];
            $courseChanged=$editing&&(int)$enrollment->course_id!==(int)$course->id;
            $studentChanged=$editing&&(int)$enrollment->user_id!==(int)$student->id;
            $hadLearning=$editing&&($enrollment->attempts()->exists()||$enrollment->documents()->exists());
            if(($courseChanged||$studentChanged)&&$hadLearning&&empty($data['reset_learning']))$this->error('reset_learning','Confirm that the current learning history will be archived before changing the course or student.');
            if($editing){
                DB::table('enrollment_revisions')->insert(['enrollment_id'=>$enrollment->id,'changed_by'=>auth()->id(),'reason'=>$data['change_reason'],'previous_details'=>json_encode(['enrollment'=>$enrollment->attributesToArray(),'student_name'=>$enrollment->user?->name,'payments'=>$enrollment->payments()->get()->toArray(),'attempts'=>($courseChanged||$studentChanged)?$enrollment->attempts()->with('adjustments')->get()->toArray():[]]),'created_at'=>now(),'updated_at'=>now()]);
                // Payment receipts retain the original course, registration and payer after a transfer.
                foreach($enrollment->payments()->get() as $payment){
                    $payment->metadata=array_merge(['course_name'=>$enrollment->course_snapshot['name']??$enrollment->course?->name,'registration_number'=>$enrollment->registration_number,'original_user_id'=>$enrollment->user_id,'course_id'=>$enrollment->course_id,'enrollment_fee'=>$enrollment->amount],$payment->metadata??[]);
                    if($studentChanged){$payment->payer_name=$payment->payer_name?:$enrollment->user?->name;$payment->user_id=$student->id;}
                    $payment->save();
                }
                if($courseChanged||$studentChanged){
                    $enrollment->documents()->where('status','current')->update(['status'=>'revoked']);
                    DB::table('mark_adjustments')->whereIn('exam_attempt_id',$enrollment->attempts()->select('id'))->delete();
                    $enrollment->attempts()->delete(); // Full attempts and mark adjustments are retained in the revision above.
                }
            }
            $needsSnapshot=!$editing||$courseChanged||empty($enrollment->course_snapshot['subjects']);
            if($needsSnapshot){
                try{$snapshot=app(AcademicService::class)->captureSnapshot($course);}
                catch(ValidationException $e){
                    if(in_array($data['status'],['enrolled','completed']))throw $e;
                    $snapshot=['name'=>$course->name,'code'=>$course->code,'duration'=>$course->duration,'revision'=>$course->revision,'pass_percentage'=>(float)$course->pass_percentage,'subjects'=>[]];
                }
                $enrollment->course_snapshot=$snapshot;
            }
            $previousStatus=$enrollment->status;
            $enrollment->fill(collect($data)->only(['registration_number','user_id','course_id','country','currency','amount','status','started_at','completed_at','notes'])->all());
            $enrollment->registration_number=$data['registration_number']??Enrollment::generateRegistrationNumber();
            $enrollment->country=strtoupper($data['country']);
            if($courseChanged||$studentChanged){$enrollment->started_at=null;$enrollment->completed_at=null;}
            $enrollment->blocked_from_status=$data['status']==='suspended'?($enrollment->blocked_from_status?:($previousStatus==='suspended'?'pending':$previousStatus)):null;
            $enrollment->save();
            if($managePayments){
                foreach($data['payments']??[] as $id=>$fields){
                    $payment=$enrollment->payments()->whereKey($id)->lockForUpdate()->first();
                    if(!$payment)$this->error('payments','A selected payment does not belong to this enrollment. Reload the form.');
                    $this->savePayment($enrollment,$payment,$fields);
                }
                if(!empty($data['new_payment']['status']))$this->savePayment($enrollment,new Payment,$data['new_payment']);
            }
            $paymentStatus = $enrollment->paymentStatus();
            if ($receivedPaymentBefore && $enrollment->status === $previousStatus && $paymentStatus !== 'paid') {
                if ($paymentStatus === 'pending') $enrollment->update(['status' => 'pending']);
                elseif ($previousStatus === 'completed') $enrollment->update(['status' => 'enrolled']);
            }
            if ($managePayments && $paymentStatus === 'paid' && $enrollment->canMakePayment() && $enrollment->canRestoreCompletion()) {
                $enrollment->update(['status' => 'completed']);
            }
            if ($enrollment->status === 'enrolled' && $paymentStatus === 'pending') {
                $this->error('status', 'Record a payment before activating this enrollment.');
            }
            if ($enrollment->status === 'completed' && $paymentStatus !== 'paid') {
                $this->error('status', 'Record the full course fee before marking this enrollment completed.');
            }
            Audit::record($editing?'enrollment.updated':'enrollment.created',$enrollment,collect($before)->except('course_snapshot')->all(),['registration_number'=>$enrollment->registration_number,'student'=>$student->name,'course'=>$course->name,'status'=>$enrollment->status,'amount'=>$enrollment->amount,'currency'=>$enrollment->currency,'reason'=>$data['change_reason']??'Created by administrator','learning_archived'=>($courseChanged||$studentChanged)&&$hadLearning]);
            return $enrollment;
        });
    }

    private function savePayment(Enrollment $enrollment, Payment $payment, array $fields): void
    {
        $before=$payment->exists?$payment->getAttributes():[];
        $partial = $fields['status'] === 'partial';
        if ($partial) {
            if ($payment->exists && !$payment->is_manual && $payment->mode !== 'manual') {
                $this->error('payments', 'Partial payment can only be selected for a manual payment record.');
            }
            if (round((float) $fields['amount'], 2) >= (float) $enrollment->amount) {
                $this->error('payments', 'A partial payment must be less than the course fee.');
            }
            $fields['status'] = 'captured';
        }
        if(in_array($fields['status'],['captured','refunded'])){
            if(empty($fields['paid_at']))$this->error('payments','Enter the payment date for every paid or refunded entry.');
            if($fields['method']!=='cash'&&empty($fields['reference']))$this->error('payments','Enter a transaction reference for non-cash paid or refunded entries.');
            if($fields['status']==='captured'&&$fields['method']!=='cash'&&Payment::where('status','captured')->where(function($q)use($fields){$q->where('reference',$fields['reference'])->orWhere('payment_id',$fields['reference']);})->when($payment->exists,fn($q)=>$q->where('id','!=',$payment->id))->exists())$this->error('payments','This transaction reference has already been recorded as paid. Check the existing payment instead of counting it twice.');
            if($fields['currency']!==$enrollment->currency)$this->error('currency','Paid and refunded entries must use the enrollment currency. Keep historical entries in their original currency and use a separate enrollment for a currency transfer.');
        }
        $payment->fill(collect($fields)->only(['status','method','reference','amount','currency','paid_at','payer_name','notes'])->all());
        $financialChange=$payment->isDirty(['status','amount','currency']);
        $payment->enrollment_id=$enrollment->id;$payment->user_id=$enrollment->user_id;$payment->recorded_by=auth()->id();
        if(!$payment->exists){$payment->is_manual=true;$payment->mode='manual';}
        $metadata=array_merge(['course_name'=>$enrollment->course_snapshot['name']??$enrollment->course?->name,'registration_number'=>$enrollment->registration_number],$payment->metadata??[]);
        $metadata['needs_reconciliation']=false;$metadata['exclude_from_balance']=false;
        if ($partial) $metadata['partial_payment'] = true;
        else unset($metadata['partial_payment']);
        if(!$payment->is_manual&&$financialChange)$metadata['admin_override']=true;
        $payment->metadata=$metadata;$payment->save();
        Audit::record('payment.admin_updated',$payment,$before,collect($payment->getAttributes())->except('metadata')->all());
    }

    private function error(string $field,string $message): void { throw ValidationException::withMessages([$field=>$message]); }
}

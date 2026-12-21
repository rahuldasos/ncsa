<?php
namespace App\Services;
use App\Models\{Enrollment,Payment};
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Validation\ValidationException;
class PaymentService {
 public const DEFAULT_MINIMUM_FIRST_PAYMENT_PERCENT = 50;

 public function ready(){return (bool)(Settings::get('razorpay_key_id')&&Settings::get('razorpay_key_secret'));}
 public function api(){abort_unless($this->ready(),422,'Online payment is not configured. Please contact the academy.');return Http::withBasicAuth(Settings::get('razorpay_key_id'),Settings::get('razorpay_key_secret'))->timeout(25)->acceptJson();}

 public function gatewayMinimum(Enrollment $enrollment): int
 {
     return $enrollment->currency === 'INR' ? 100 : 1;
 }

 public function minimumOrderAmount(Enrollment $enrollment, float $paidAmount): int
 {
     $gatewayMinimum = $this->gatewayMinimum($enrollment);
     if ($paidAmount > 0) return $gatewayMinimum;

     $fee = (int) round((float) $enrollment->amount * 100);
     $percent = (int) (Settings::get('razorpay_minimum_first_payment_percent') ?: self::DEFAULT_MINIMUM_FIRST_PAYMENT_PERCENT);

     return max($gatewayMinimum, intdiv($fee * $percent + 99, 100));
 }

 public function order(Enrollment $enrollment, ?int $amount = null): Payment
 {
     return DB::transaction(function () use ($enrollment, $amount) {
         $ownerId = $enrollment->user_id;
         $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();
         abort_unless((int) $enrollment->user_id === (int) $ownerId, 403);
         abort_unless($enrollment->canMakePayment(), 422, 'This enrollment is not open for payment.');

         $paidAmount = $enrollment->paidAmount(true);
         $balance = (int) round(((float) $enrollment->amount - $paidAmount) * 100);
         abort_unless($balance > 0, 422, 'The course fee has already been paid.');
         $amount ??= $balance;
         $minimum = $this->minimumOrderAmount($enrollment, $paidAmount);
         if ($amount < $minimum || $amount > $balance) {
             $message = $minimum > $balance ? 'Contact the academy to pay this balance.'
                 : 'Enter an amount between '.$enrollment->currency.' '.number_format($minimum / 100, 2).' and '.number_format($balance / 100, 2).'.';
             throw ValidationException::withMessages(['amount' => $message]);
         }
         if ($amount < $balance && $balance - $amount < $this->gatewayMinimum($enrollment)) {
             throw ValidationException::withMessages(['amount' => 'Choose a smaller installment or pay the full balance.']);
         }

         $mode = Settings::get('razorpay_mode', 'test');
         $keyId = Settings::get('razorpay_key_id');
         $orderMetadata = [
             'key_id' => $keyId,
             'course_id' => $enrollment->course_id,
             'course_name' => $enrollment->course_snapshot['name'] ?? $enrollment->course?->name,
             'registration_number' => $enrollment->registration_number,
             'enrollment_fee' => $enrollment->amount,
             'balance_at_order' => $balance,
         ];
         $existingOrder = $enrollment->payments()->where('user_id', $enrollment->user_id)
             ->where('currency', $enrollment->currency)->where('mode', $mode)->where('amount', $amount / 100)
             ->whereNotNull('order_id')->whereIn('status', ['created', 'failed'])->latest('id')->get()
             ->first(fn (Payment $payment) => empty($payment->metadata['admin_override'])
                 && array_intersect_key($payment->metadata ?? [], $orderMetadata) == $orderMetadata);
         if ($existingOrder) return $existingOrder;

         $response = $this->api()->post('https://api.razorpay.com/v1/orders', [
             'amount' => $amount,
             'currency' => $enrollment->currency,
             'receipt' => 'enrollment_'.$enrollment->id.'_'.bin2hex(random_bytes(5)),
             'notes' => ['enrollment_id' => (string) $enrollment->id, 'registration' => $enrollment->registration_number],
         ]);
         $orderId = $response->json('id');
         if (!$response->successful() || !is_string($orderId) || $orderId === '') {
             throw ValidationException::withMessages(['payment' => 'The gateway could not create this order. Please try again or contact the academy.']);
         }

         return $enrollment->payments()->create([
             'user_id' => $enrollment->user_id, 'order_id' => $orderId, 'amount' => $amount / 100,
             'currency' => $enrollment->currency, 'mode' => $mode, 'method' => 'online',
             'status' => 'created', 'metadata' => $orderMetadata,
         ]);
     });
 }

 public function recordFailedAttempt(Payment $payment): void
 {
     DB::transaction(function () use ($payment) {
         Enrollment::whereKey($payment->enrollment_id)->lockForUpdate()->firstOrFail();
         $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
         if ($payment->status === 'created' && empty($payment->metadata['admin_override'])) {
             $payment->update(['status' => 'failed']);
         }
     });
 }
 public function capture(Payment $payment,array $entity){return DB::transaction(function()use($payment,$entity){
  // Use the same lock order as admin changes to avoid enrollment/payment deadlocks.
  $enrollment=Enrollment::whereKey($payment->enrollment_id)->lockForUpdate()->firstOrFail();$payment=Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
  if(($entity['order_id']??'')!==$payment->order_id||($entity['currency']??'')!==$payment->currency||(int)($entity['amount']??0)!==(int)round((float)$payment->amount*100)||($entity['status']??'')!=='captured'||empty($entity['id']))throw ValidationException::withMessages(['payment'=>'Payment has not been captured for the expected order, amount and currency.']);
  if($payment->status==='captured'){
   abort_unless($payment->payment_id===$entity['id'],409,'A different payment has already been captured for this order.');
   return $payment;
  }
  if(Payment::where('payment_id',$entity['id'])->where('id','!=',$payment->id)->exists())abort(409,'Payment already reconciled.');
  $meta=$payment->metadata??[];
  $stale=(isset($meta['original_user_id'])&&(int)$meta['original_user_id']!==(int)$enrollment->user_id) || $payment->currency!==$enrollment->currency || (int)$payment->user_id!==(int)$enrollment->user_id || (isset($meta['course_id'])&&(int)$meta['course_id']!==(int)$enrollment->course_id) || (isset($meta['enrollment_fee'])&&round((float)$meta['enrollment_fee'],2)!==round((float)$enrollment->amount,2));
  if(!empty($meta['admin_override'])||$payment->status==='refunded'){
   $payment->update(['metadata'=>array_merge($meta,['needs_reconciliation'=>true,'gateway_capture_reference'=>$entity['id']])]);
   Audit::record('payment.reconciliation_required',$payment,[],['reason'=>'Gateway capture arrived after an administrative correction.']);return $payment;
  }
  $blocked=$enrollment->status==='suspended';
  $balance = max(0, round((float) $enrollment->amount - $enrollment->paidAmount(true), 2));
  $surplus = $stale ? 0 : max(0, round((float) $payment->amount - $balance, 2));
  $needsReconciliation = $stale || $blocked || $surplus > 0;
  $payment->update(['payment_id'=>$entity['id'],'reference'=>$entity['id'],'method'=>in_array($entity['method']??'',['upi','card'])?$entity['method']:'online','status'=>'captured','paid_at'=>now(),'metadata'=>array_merge(['course_name'=>$enrollment->course_snapshot['name']??$enrollment->course?->name,'registration_number'=>$enrollment->registration_number],$meta,['needs_reconciliation'=>$needsReconciliation,'exclude_from_balance'=>$stale,'surplus_amount'=>$surplus])]);
  $activate=!$stale&&!$blocked&&$enrollment->status==='pending';
  if ($activate) {
      $enrollment->update(['status' => 'enrolled']);
      MailOutbox::queue($enrollment->user->email, 'You are enrolled at NCSA', 'general', [
          'name' => $enrollment->user->name, 'message' => 'Payment received. Your course is ready to start.',
          'url' => url('student/courses/'.$enrollment->id),
      ], $enrollment->user_id);
  }
  if (!$stale && !$blocked && $enrollment->status === 'enrolled' && (float) $payment->amount >= $balance && $enrollment->canRestoreCompletion()) {
      $enrollment->update(['status' => 'completed']);
  }
  Audit::record('payment.captured',$payment,[],['amount'=>$payment->amount,'currency'=>$payment->currency,'enrollment_activated'=>$activate,'needs_reconciliation'=>$needsReconciliation,'exclude_from_balance'=>$stale,'surplus_amount'=>$surplus]);return $payment;
 });}
}

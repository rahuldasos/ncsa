<?php
namespace App\Http\Controllers;
use App\Models\{Enrollment,Payment,PaymentEvent};
use App\Services\{PaymentService,Settings};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PaymentController extends Controller {
 private function owns($request,$enrollment){abort_unless((int)$enrollment->user_id===(int)$request->user()->id,403);}
 public function order(Request $request, Enrollment $enrollment, PaymentService $service)
 {
     $this->owns($request, $enrollment);
     $data = $request->validate(['amount' => ['sometimes', 'required', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/']]);
     $amount = isset($data['amount']) ? (int) round((float) $data['amount'] * 100) : null;
     $payment = $service->order($enrollment, $amount);

     return response()->json([
         'order_id' => $payment->order_id, 'key_id' => $payment->metadata['key_id'],
         'amount' => (int) round((float) $payment->amount * 100), 'currency' => $payment->currency,
         'name' => Settings::get('company_name', 'NCSA'),
         'prefill' => ['name' => $request->user()->name, 'email' => $request->user()->email, 'contact' => $request->user()->mobile],
     ]);
 }
 public function verify(Request $request,PaymentService $service){$data=$request->validate(['razorpay_order_id'=>'required|string|max:100','razorpay_payment_id'=>'required|string|max:100','razorpay_signature'=>'required|string|size:64']);$payment=Payment::where('order_id',$data['razorpay_order_id'])->where('user_id',$request->user()->id)->firstOrFail();$signature=hash_hmac('sha256',$payment->order_id.'|'.$data['razorpay_payment_id'],(string)Settings::get('razorpay_key_secret'));abort_unless(hash_equals($signature,$data['razorpay_signature']),422,'Payment signature is invalid.');$response=$service->api()->get('https://api.razorpay.com/v1/payments/'.rawurlencode($data['razorpay_payment_id']));abort_unless($response->successful(),422,'Unable to verify payment. Please check again shortly.');$service->capture($payment,$response->json());return response()->json(['success'=>true,'redirect'=>url('student/courses/'.$payment->enrollment_id)]);}
 public function status(Request $request, Enrollment $enrollment)
 {
     $this->owns($request, $enrollment);
     $balance = $enrollment->balanceDue();

     return response()->json([
         'status' => $enrollment->status, 'payment_status' => $enrollment->paymentStatus(),
         'paid' => $balance === 0.0, 'balance' => $balance,
     ]);
 }
 public function webhook(Request $request,PaymentService $service){$secret=Settings::get('razorpay_webhook_secret');abort_unless($secret,503);$raw=$request->getContent();abort_if(strlen($raw)>1048576,413);abort_unless(hash_equals(hash_hmac('sha256',$raw,$secret),(string)$request->header('X-Razorpay-Signature')),400);$payload=json_decode($raw,true,64,JSON_THROW_ON_ERROR);$eventId=$request->header('X-Razorpay-Event-Id')?:hash('sha256',$raw);return DB::transaction(function()use($payload,$eventId,$service){$event=PaymentEvent::firstOrCreate(['event_id'=>$eventId],['type'=>$payload['event']??'unknown','payload'=>$payload]);$event=PaymentEvent::whereKey($event->id)->lockForUpdate()->firstOrFail();if($event->processed_at)return response()->json(['ok'=>true]);$entity=data_get($payload,'payload.payment.entity',[]);$payment=Payment::where('order_id',$entity['order_id']??'')->first();if($payment&&($payload['event']??'')==='payment.captured')$service->capture($payment,$entity);elseif($payment&&($payload['event']??'')==='payment.failed')$service->recordFailedAttempt($payment);$event->update(['processed_at'=>now()]);return response()->json(['ok'=>true]);});}
 public function receipt(Request $request,Payment $payment){abort_unless((int)$payment->user_id===(int)$request->user()->id&&$payment->status==='captured',403);$payment->load('enrollment.course','user');$pdf=new \Dompdf\Dompdf(['isRemoteEnabled'=>false]);$pdf->loadHtml(view('pdf.receipt',compact('payment'))->render());$pdf->setPaper('A4');$pdf->render();return response($pdf->output())->header('Content-Type','application/pdf')->header('Content-Disposition','attachment; filename="receipt-'.$payment->id.'.pdf"');}
}

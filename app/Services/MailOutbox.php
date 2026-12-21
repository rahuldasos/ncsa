<?php
namespace App\Services;
use App\Models\{Enrollment,MailDelivery};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\{Crypt,Mail};
class MailOutbox {
 public static function queue($to,$subject,$template,$payload,$userId=null){return MailDelivery::create(['user_id'=>$userId,'to'=>$to,'subject'=>$subject,'template'=>$template,'payload'=>Crypt::encryptString(json_encode($payload,JSON_THROW_ON_ERROR)),'status'=>'queued']);}
 public static function deliver(MailDelivery $delivery){if(in_array($delivery->status,['sent','cancelled'],true))return;if(!Settings::get('smtp_host')||!Settings::get('mail_from_address'))throw new \RuntimeException('Configure SMTP host and sender in admin settings.');$payload=json_decode(Crypt::decryptString($delivery->payload),true);if($delivery->template==='credentials'&&isset($payload['expires_at'])&&time()>$payload['expires_at']){$payload=['message'=>'Your NCSA account is ready. Use Forgot password to set your password.','url'=>url('forgot-password')];}
  config(['mail.default'=>'smtp','mail.mailers.smtp.host'=>Settings::get('smtp_host'),'mail.mailers.smtp.port'=>(int)Settings::get('smtp_port',587),'mail.mailers.smtp.username'=>Settings::get('smtp_username'),'mail.mailers.smtp.password'=>Settings::get('smtp_password'),'mail.mailers.smtp.encryption'=>Settings::get('smtp_encryption','tls'),'mail.from.address'=>Settings::get('mail_from_address'),'mail.from.name'=>Settings::get('mail_from_name',Settings::get('company_name','NCSA'))]);app('mail.manager')->purge('smtp');
  try {
   $delivery->increment('attempts');
   $documents = app(DocumentService::class);
   $attachments = $delivery->template === 'documents' ? self::eligibleAttachments($delivery, $payload, $documents) : collect();
   if ($delivery->template === 'documents' && $attachments->isEmpty()) {
    $delivery->update([
     'status' => 'cancelled',
     'last_error' => 'The recipient or document eligibility changed before delivery.',
     'payload' => Crypt::encryptString(json_encode(['cancelled' => true])),
    ]);
    return;
   }

   Mail::send('emails.notification', ['payload' => $payload, 'template' => $delivery->template], function ($mail) use ($delivery, $attachments, $documents) {
    $mail->to($delivery->to)->subject($delivery->subject);
    foreach ($attachments as $document) {
     $mail->attachData($documents->provisionalPdf($document), $document->type.'-'.$document->serial.'-provisional.pdf', ['mime' => 'application/pdf']);
    }
   });
   $delivery->update(['status'=>'sent','sent_at'=>now(),'last_error'=>null,'payload'=>Crypt::encryptString(json_encode(['delivered'=>true]))]);
  } catch (\Throwable $e) {
   $delivery->update(['status'=>'failed','last_error'=>'Delivery failed. Check SMTP configuration and retry.']);
   throw new \RuntimeException('Email delivery failed. Check SMTP settings.', 0, $e);
  }
 }

 private static function eligibleAttachments(MailDelivery $delivery, array $payload, DocumentService $documents): Collection
 {
  $enrollment = Enrollment::with('user')->find($payload['enrollment_id'] ?? null);
  $student = $enrollment?->user;
  if (!$student || !$student->is_student || !$student->is_active || (int) $student->id !== (int) $delivery->user_id || $student->email !== $delivery->to) {
   return collect();
  }

  return $documents->studentDocuments($enrollment)
   ->whereIn('id', $payload['document_ids'] ?? []);
 }
}

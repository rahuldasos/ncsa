<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\MailDelivery;
use App\Services\{MailOutbox,Settings};
class SendOutbox extends Command {
 protected $signature='ncsa:send-mail {--limit=20}';protected $description='Deliver queued encrypted email messages';
 public function handle(){if(!Settings::get('smtp_host')||!Settings::get('mail_from_address')){$this->warn('Mail remains queued until SMTP is configured.');return 0;}foreach(MailDelivery::where('status','queued')->where('attempts','<',5)->orderBy('id')->limit(min(100,max(1,(int)$this->option('limit'))))->get()as$delivery){try{MailOutbox::deliver($delivery);$this->info(($delivery->status === 'cancelled' ? 'Cancelled' : 'Sent').' delivery #'.$delivery->id);}catch(\Throwable $e){$this->error('Delivery #'.$delivery->id.' failed. Check SMTP settings.');}}return 0;}
}

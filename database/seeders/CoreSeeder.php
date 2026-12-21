<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Services\Settings;
class CoreSeeder extends Seeder {
 public function run(){
  $roles=['super-admin'=>['Super Administrator',['*']],'administrator'=>['Administrator',['dashboard.view','content.manage','courses.manage','students.manage','enrollments.manage','payments.view','payments.add','payments.edit','exams.manage','results.manage','documents.manage','users.manage','audit.view']],'academic'=>['Academic / Examinations',['dashboard.view','courses.manage','students.manage','enrollments.manage','exams.manage','results.manage','documents.manage']],'accounts'=>['Accounts',['dashboard.view','payments.view','payments.add','payments.edit','students.manage','enrollments.manage']],'content-editor'=>['Content Editor',['dashboard.view','content.manage','courses.manage']]];
  foreach($roles as$slug=>[$name,$permissions])Role::firstOrCreate(['slug'=>$slug],['name'=>$name,'permissions'=>$permissions]);
  foreach(['company_name'=>'National Council of Skill Academy','tagline'=>'Skills for a brighter tomorrow.','logo'=>'assets/images/ncsa-logo.svg','phone'=>'','email'=>'','address'=>'','footer_text'=>'Build practical skills. Create new possibilities.','razorpay_mode'=>'test','default_pass_percentage'=>40,'certificate_signatory'=>'Authorized Signatory','smtp_port'=>587,'smtp_encryption'=>'tls','mail_from_name'=>'National Council of Skill Academy']as$key=>$value)if(!\App\Models\Setting::where('key',$key)->exists())Settings::set($key,$value);
 }
}

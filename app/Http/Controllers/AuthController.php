<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\{Audit,MailOutbox};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Hash,Password};
use Illuminate\Support\Str;
class AuthController extends Controller {
 public function loginForm(Request $request){if($request->query('course_id'))$request->session()->put('selected_course',(int)$request->query('course_id'));return view('auth.login');}
 public function login(Request $request){
  $data=$request->validate(['login'=>'required|string|max:255','password'=>'required|string']);$identifier=trim($data['login']);$user=null;
  if(str_contains($identifier,'@'))$user=User::where('email',strtolower($identifier))->first();
  elseif(preg_match('/^[+0-9()\s.\-]+$/',$identifier)){
   $digits=preg_replace('/[^0-9]/','',$identifier);
   if(strlen($digits)>=5){
    if(str_starts_with($identifier,'+'))$user=User::where('mobile','+'.$digits)->first();
    else{
     $matches=User::where('is_active',true)->where('mobile','like','%'.$digits)->get()->filter(fn($account)=>$account->username===$digits||preg_replace('/[^0-9]/','',$account->mobile??'')===$digits);
     // A national number shared across countries is ambiguous; email remains an exact account identifier.
     if($matches->count()===1)$user=$matches->first();
    }
   }
  }
  if(!$user||!$user->is_active||!Hash::check($data['password'],$user->password))return back()->withErrors(['login'=>'The login details are incorrect. You can also sign in with your email address.'])->onlyInput('login');
  Auth::login($user,$request->boolean('remember'));$request->session()->regenerate();Audit::record('auth.login',$user);return $this->destination($request,$user);
 }
 private function destination(Request $request,User $user){$course=$request->session()->pull('selected_course');if($course&&$user->is_student)return redirect('student/apply-new-course?course_id='.(int)$course);return redirect($user->isStaff()?'admin/dashboard':'student/dashboard');}
 public function logout(Request $request){Audit::record('auth.logout',$request->user());Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect('login');}
 public function forgotForm(){return view('auth.forgot-password');}
 public function forgot(Request $request){$data=$request->validate(['email'=>'required|email|max:255']);$user=User::where('email',$data['email'])->where('is_active',true)->first();if($user){$token=Password::broker()->createToken($user);MailOutbox::queue($user->email,'Reset your NCSA password','general',['name'=>$user->name,'message'=>'Use this link to reset your password. It expires in 60 minutes.','url'=>url('reset-password/'.$token).'?email='.urlencode($user->email)],$user->id);}return back()->with('status','If that email belongs to an account, password reset instructions have been queued.');}
 public function resetForm(Request $request,$token){return view('auth.reset-password',['token'=>$token,'email'=>$request->query('email','')]);}
 public function reset(Request $request){$data=$request->validate(['token'=>'required','email'=>'required|email','password'=>['required','confirmed','min:8','max:128','regex:/[a-zA-Z]/','regex:/[0-9]/']]);$status=Password::reset($data,function(User $user,$password){$user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save();Audit::record('auth.password_reset',$user);});return $status===Password::PASSWORD_RESET?redirect('login')->with('status','Password updated. You can now sign in.'):back()->withErrors(['email'=>__($status)]);}
 public function changeForm(){return view('auth.change-password');}
 public function change(Request $request){$data=$request->validate(['current_password'=>'required|string','password'=>['required','confirmed','min:8','max:128','different:current_password','regex:/[a-zA-Z]/','regex:/[0-9]/']]);if(!Hash::check($data['current_password'],$request->user()->password))return back()->withErrors(['current_password'=>'Current password is incorrect.']);$request->user()->update(['password'=>Hash::make($data['password']),'remember_token'=>Str::random(60)]);$request->session()->regenerate();Audit::record('auth.password_changed',$request->user());return $this->destination($request,$request->user());}
}

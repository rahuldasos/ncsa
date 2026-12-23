<?php

namespace App\Http\Controllers;

use App\Models\{User,Role,Category,Course,Subject,Question,Enrollment,Payment,ExamAttempt,Document,ContentEntry,AuditLog,MailDelivery,MarkAdjustment,LeadCall,HardcopyRequest};
use App\Services\{Audit,Html,Settings,MailOutbox,AcademicService,DocumentService,EnrollmentService,AdminEnrollmentService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public static function resourcePaths(): array
    {
        return ['courses'=>'courses','course-categories'=>'course-categories','subjects'=>'subjects','questions'=>'questions','pages'=>'pages','faqs'=>'faqs','team-members'=>'team-members','faculty-members'=>'faculty-members','notices'=>'notices','jobs'=>'jobs','gallery-albums'=>'gallery-albums','downloads'=>'downloads','students'=>'students','enrollments'=>'enrollments','users'=>'users','roles'=>'roles','homepage-sections'=>'homepage-sections','hero-slides'=>'hero-slides'];
    }

    public static function permissionsList(): array
    {
        return \App\Support\Permissions::validationKeys();
    }

    private function allow(string $permission): void { abort_unless(auth()->user()->canAccess($permission),403); }

    private function studentFields(): array
    {
        return [
            'name'=>['text','Student name'],'profile.father_name'=>['text',"Father’s name"],'profile.mother_name'=>['text',"Mother’s name"],
            'profile.gender'=>['gender','Gender'],'profile.dob'=>['date','Date of birth'],
            'email'=>['email','Email address'],'mobile'=>['text','Mobile number including calling code'],'profile.country_code'=>['text','Calling code'],
            'profile.country'=>['country','Country'],'profile.address'=>['textarea','Complete postal address'],'profile.district'=>['text','District / city'],'profile.state'=>['text','State / province'],'profile.postal_code'=>['text','PIN / postal code'],
            'profile.qualification'=>['text','Educational qualification'],'profile.photo_path'=>['student_image','Passport photograph'],'profile.signature_path'=>['student_image','Signature'],'profile.qualification_path'=>['student_document','Qualification document'],
            'is_active'=>['checkbox','Account active'],'password'=>['password','New password (leave blank to keep current)'],
        ];
    }

    private function definition(string $key): array
    {
        $defs = [
            'courses'=>[Course::class,'Courses','courses.manage','name',['name','code','duration','price_inr','is_published'],[
                'name'=>['text','Course name'],'slug'=>['text','URL slug'],'code'=>['text','NCSA course code'],'category_id'=>['category','Primary category'],'image'=>['image','Feature image'],'content'=>['rich','Course content'],'eligibility'=>['textarea','Eligibility'],'duration'=>['text','Duration'],'price_inr'=>['number','India price (INR)'],'price_usd'=>['number','International price (USD)'],'pass_percentage'=>['number','Passing percentage'],'is_published'=>['checkbox','Publish listing'],'enrollment_enabled'=>['checkbox','Enable enrollment'],'featured'=>['checkbox','Featured course'],'is_demo'=>['checkbox','Demonstration course']]],
            'course-categories'=>[Category::class,'Course categories','courses.manage','name',['name','slug','is_published'],['name'=>['text','Category name'],'slug'=>['text','URL slug'],'description'=>['rich','Description'],'image'=>['image','Category image'],'sort_order'=>['number','Display order'],'is_published'=>['checkbox','Published']]],
            'subjects'=>[Subject::class,'Subjects','courses.manage','title',['title','course_id','sort_order','is_published'],['course_id'=>['course','Course'],'title'=>['text','Subject title'],'slug'=>['text','Subject slug'],'image'=>['image','Subject image'],'content'=>['rich','Learning content'],'pdf_path'=>['pdf','Subject PDF'],'sort_order'=>['number','Display order'],'is_published'=>['checkbox','Published']]],
            'questions'=>[Question::class,'MCQ questions','exams.manage','text',['text','subject_id','marks'],['subject_id'=>['subject','Subject'],'text'=>['textarea','Question'],'options'=>['options','Answer options'],'correct_option'=>['answer','Correct answer'],'marks'=>['number','Marks'],'sort_order'=>['number','Display order']]],
            'students'=>[User::class,'Students','students.manage','name',['name','email','mobile','is_active'],$this->studentFields()],
            'users'=>[User::class,'Staff accounts','users.manage','name',['name','email','mobile','is_active'],['name'=>['text','Name'],'email'=>['email','Email'],'mobile'=>['text','Mobile with country code'],'password'=>['password','Password (blank keeps current)'],'is_active'=>['checkbox','Account active'],'role_ids'=>['roles','Assigned roles']]],
            'roles'=>[Role::class,'Roles','roles.manage','name',['name','slug'],['name'=>['text','Role name'],'slug'=>['text','Role identifier'],'permissions'=>['permissions','Allowed actions']]],
            'enrollments'=>[Enrollment::class,'Enrollments','enrollments.manage','registration_number',['registration_number','user_id','course_id','status','currency','amount'],['user_id'=>['student','Student'],'course_id'=>['course','Course'],'country'=>['text','Country ISO code']]],
            'hero-slides' => [ContentEntry::class, 'Hero slides', 'content.manage', 'title', ['title', 'sort_order', 'status'], [
                'title' => ['text', 'Slide title'],
                'image' => ['image', 'Banner image'],
                'data.link' => ['text', 'Destination link'],
                'sort_order' => ['number', 'Display order'],
                'status' => ['status', 'Publication status'],
            ], ContentEntry::HERO_SLIDE],
        ];
        $content = ['pages'=>['page','Pages'],'faqs'=>['faq','FAQs'],'team-members'=>['team','Team members'],'faculty-members'=>['faculty','Faculty members'],'notices'=>['notice','Notices'],'jobs'=>['job','Job opportunities'],'gallery-albums'=>['gallery','Gallery albums'],'downloads'=>['download','Public downloads'],'homepage-sections'=>['homepage','Homepage sections']];
        if (isset($content[$key])) {
            [$type,$title]=$content[$key];
            $fields=['title'=>['text','Title'],'slug'=>['text','URL slug'],'excerpt'=>['textarea','Short description'],'content'=>['rich','Content'],'image'=>['image','Image'],'status'=>['status','Publication status'],'sort_order'=>['number','Display order']];
            if($type==='job') $fields += ['data.employer'=>['text','Employer'],'data.location'=>['text','Location'],'data.category'=>['text','Job category'],'data.employment_type'=>['text','Employment type'],'data.deadline'=>['date','Application deadline'],'data.apply_url'=>['url','External application URL']];
            if(in_array($type,['team','faculty'])) $fields+=['data.designation'=>['text','Designation'],'data.specialty'=>['text','Specialty']];
            if($type==='download') $fields['file_path']=['public_pdf','Public PDF'];
            if($type==='homepage') $fields+=['data.button_text'=>['text','Button text'],'data.button_url'=>['text','Button URL'],'data.secondary_image'=>['image','Secondary image']];
            $defs[$key]=[ContentEntry::class,$title,'content.manage','title',['title','slug','status'], $fields,$type];
        }
        abort_unless(isset($defs[$key]),404);
        [$model,$title,$permission,$label,$columns,$fields]=$defs[$key];
        return compact('key','model','title','permission','label','columns','fields')+['type'=>$defs[$key][6]??null,'seo'=>in_array($key,['courses','course-categories','pages','notices','jobs','gallery-albums'])];
    }

    private function resource(Request $r): array { $d=$this->definition($r->route('resource')); $action=match($r->route()->getActionMethod()){'create','store'=>'add','edit','update','changeStatus','archive'=>'edit','destroy'=>'delete',default=>'view'}; $this->allow($d['key'].'.'.$action); return $d; }
    private function base(array $d): string { return 'admin/'.(self::resourcePaths()[$d['key']]??$d['key']); }
    private function query(array $d) {
        $q=$d['model']::query();
        if($d['type'])$q->where('type',$d['type']);
        if(in_array($d['key'],['students','users']))$q->where('is_student',$d['key']==='students');
        $relations=['enrollments'=>['user','course','payments'],'subjects'=>['course'],'questions'=>['subject'],'courses'=>['category','author'],'users'=>['roles']];
        if(isset($relations[$d['key']]))$q->with($relations[$d['key']]);
        return $q;
    }
    private function record(Request $r,array $d) { $q=$this->query($d);if($d['key']==='subjects'&&$r->route('course'))$q->where('course_id',$r->route('course'));if($d['key']==='questions'&&$r->route('subject'))$q->where('subject_id',$r->route('subject'));return $q->findOrFail($r->route('record')); }
    private function options(): array {
        return ['category'=>Category::orderBy('name')->pluck('name','id'),'course'=>Course::orderBy('name')->pluck('name','id'),'subject'=>Subject::orderBy('title')->pluck('title','id'),'student'=>User::where('is_student',true)->orderBy('name')->pluck('name','id'),'roles'=>Role::orderBy('name')->pluck('name','id'),'permissions'=>self::permissionsList()];
    }

    public function dashboard(Request $r) {
        $this->allow('dashboard.view');
        $stats=['students'=>User::where('is_student',true)->count(),'courses'=>Course::count(),'enrolled'=>Enrollment::whereIn('status',['enrolled','completed'])->count(),'pending'=>Enrollment::where('status','pending')->count()];
        $revenue=['INR'=>Payment::where('status','captured')->where('currency','INR')->sum('amount'),'USD'=>Payment::where('status','captured')->where('currency','USD')->sum('amount')];
        $recent=Enrollment::with(['user','course'])->latest()->limit(7)->get();
        $performance=array_fill(0,10,0); foreach(ExamAttempt::where('status','submitted')->select('obtained_marks','total_marks')->get() as $a) { if($a->total_marks>0)$performance[min(9,(int)floor($a->obtained_marks/$a->total_marks*10))]++; }
        $monthly=[]; for($i=5;$i>=0;$i--){$date=now()->subMonths($i);$monthly[]=['label'=>$date->format('M'),'count'=>Enrollment::whereBetween('created_at',[$date->copy()->startOfMonth(),$date->copy()->endOfMonth()])->count()];}
        return view('admin.dashboard',compact('stats','revenue','recent','performance','monthly'));
    }

    public function index(Request $r) {
        $d=$this->resource($r);$q=$this->query($d);$recordFilters=[];
        if($d['key']==='subjects'){
            $valid=$r->validate(['course_id'=>['nullable','integer','exists:courses,id']]);
            if(!empty($valid['course_id']))$q->where('course_id',$valid['course_id']);
            $recordFilters=['name'=>'course_id','label'=>'Course','all'=>'All courses','options'=>Course::orderBy('name')->get()->mapWithKeys(fn($course)=>[$course->id=>$course->name.' · '.$course->code])];
        }elseif($d['key']==='questions'){
            $valid=$r->validate(['subject_id'=>['nullable','integer','exists:subjects,id']]);
            if(!empty($valid['subject_id']))$q->where('subject_id',$valid['subject_id']);
            $recordFilters=['name'=>'subject_id','label'=>'Subject','all'=>'All subjects','options'=>Subject::with('course:id,name')->orderBy('title')->get()->mapWithKeys(fn($subject)=>[$subject->id=>$subject->title.($subject->course?' · '.$subject->course->name:'')])];
        }
        if($r->filled('q')){
            $term='%'.mb_substr((string)$r->q,0,100).'%';
            $q->where(function($query)use($d,$term){
                $query->where($d['label'],'like',$term);
                if(in_array($d['key'],['students','users']))$query->orWhere('email','like',$term)->orWhere('mobile','like',$term);
                if($d['key']==='enrollments')$query->orWhereHas('user',fn($q)=>$q->where('name','like',$term)->orWhere('email','like',$term))->orWhereHas('course',fn($q)=>$q->where('name','like',$term));
            });
        }
        if(in_array($d['key'],['students','enrollments'])&&$r->filled('status')){
            if($d['key']==='students')$q->where('is_active',$r->status==='active');
            else if(in_array($r->status,['pending','enrolled','completed','suspended']))$q->where('status',$r->status);
        }
        if($d['key']==='subjects'&&$r->route('course'))$q->where('course_id',$r->route('course'));
        if($d['key']==='questions'&&$r->route('subject'))$q->where('subject_id',$r->route('subject'));
        if ($d['type'] === ContentEntry::HERO_SLIDE) $q->orderBy('sort_order')->orderBy('id');
        else $q->orderByDesc('id');
        $records=$q->paginate(20)->withQueryString();$base=$this->base($d);
        return view('admin.index',compact('d','records','base','recordFilters'));
    }
    public function create(Request $r) {
        $d=$this->resource($r);$record=new $d['model'];
        if($d['key']==='enrollments')return $this->enrollmentForm($record);
        $record->is_published=true;$record->is_active=true;$record->pass_percentage=40;$record->marks=1;$record->status='published';
        if($r->route('course'))$record->course_id=$r->route('course');if($r->route('subject'))$record->subject_id=$r->route('subject');
        $base=$this->base($d);$options=$this->options();return view($d['key']==='students'?'admin.student-form':'admin.form',compact('d','record','base','options'));
    }
    public function edit(Request $r) {
        $d=$this->resource($r);$record=$this->record($r,$d);$base=$this->base($d);$options=$this->options();
        if($d['key']==='enrollments'){
            return $this->enrollmentForm($record);
        }
        return view($d['key']==='students'?'admin.student-form':'admin.form',compact('d','record','base','options'));
    }

    private function enrollmentForm(Enrollment $enrollment) {
        $students=User::where('is_student',true)->orderBy('name')->get(['id','name','email','is_active']);
        $courses=Course::orderBy('name')->get(['id','name','code','price_inr','price_usd','is_published','enrollment_enabled']);
        $payments=$enrollment->exists?$enrollment->payments()->orderBy('created_at')->get():collect();
        if(!$enrollment->exists){$enrollment->status='pending';$enrollment->country='IN';$enrollment->currency='INR';}
        return view('admin.enrollment-form',compact('enrollment','students','courses','payments'));
    }

    private function saveEnrollment(Request $r,Enrollment $enrollment) {
        $rules=[
            'registration_number'=>[$enrollment->exists?'required':'nullable','string','max:100',Rule::unique('enrollments')->ignore($enrollment->id)],
            'user_id'=>['required','integer',Rule::exists('users','id')->where('is_student',true)],'course_id'=>['required','integer','exists:courses,id'],
            'country'=>['required','regex:/^[A-Za-z]{2}$/'],'currency'=>['required',Rule::in(['INR','USD'])],'amount'=>['required','numeric','min:0.01','max:999999999'],
            'status'=>['required',Rule::in(['pending','enrolled','completed','suspended'])],'notes'=>['nullable','string','max:15000'],
            'started_at'=>['nullable','date'],'completed_at'=>array_merge(['nullable','date'],$r->filled('started_at')?['after_or_equal:started_at']:[]),
            'change_reason'=>[$enrollment->exists?'required':'nullable','string','min:5','max:2000'],'reset_learning'=>['sometimes','accepted'],
        ];
        $managePayments=auth()->user()->canAccess('payments.add')||auth()->user()->canAccess('payments.edit');
        if($r->has('payments'))$this->allow('payments.edit');
        if($r->filled('new_payment.status'))$this->allow('payments.add');
        if(!$managePayments&&($r->has('payments')||$r->has('new_payment')))abort(403);
        if($managePayments){
            $rules['payments']=['nullable','array'];$rules['new_payment']=['nullable','array'];
            foreach(['payments.*','new_payment'] as $prefix){
                $optional=$prefix==='new_payment';
                $required=$optional?'required_with:new_payment.status':'required';
                $rules[$prefix.'.status']=[$optional?'nullable':'required',Rule::in(['created','captured','partial','failed','refunded'])];
                $rules[$prefix.'.method']=[$required,'nullable',Rule::in(['cash','online','upi','bank_transfer','cheque','card','other'])];
                $rules[$prefix.'.amount']=[$required,'nullable','numeric','min:0.01','max:999999999'];
                $rules[$prefix.'.currency']=[$required,'nullable',Rule::in(['INR','USD'])];
                $rules[$prefix.'.reference']=['nullable','string','max:255'];$rules[$prefix.'.payer_name']=['nullable','string','max:255'];$rules[$prefix.'.notes']=['nullable','string','max:5000'];$rules[$prefix.'.paid_at']=['nullable','date'];
            }
        }
        $valid=$r->validate($rules);
        $saved=app(AdminEnrollmentService::class)->save($enrollment,$valid,$managePayments);
        return redirect(url('admin/enrollments/'.$saved->id))->with('success','Enrollment and payment details saved successfully.');
    }

    public function changeStatus(Request $r) {
        $d=$this->resource($r);abort_unless(in_array($d['key'],['students','enrollments']),404);$record=$this->record($r,$d);
        $actions=$d['key']==='students'?['suspend','activate']:['block','unblock'];$r->validate(['action'=>['required',Rule::in($actions)]]);
        DB::transaction(function()use($r,$record,$d){
            $record=$d['model']::whereKey($record->id)->lockForUpdate()->firstOrFail();$before=$record->getAttributes();
            if($d['key']==='students')$record->is_active=$r->action==='activate';
            elseif($r->action==='block'){
                if($record->status!=='suspended'){$record->blocked_from_status=$record->status;$record->status='suspended';}
            }else{
                if($record->status==='suspended'){
                    $record->status = match ($record->paymentStatus()) {
                        'paid' => $record->blocked_from_status === 'completed' || $record->canRestoreCompletion() ? 'completed' : 'enrolled',
                        'partial' => 'enrolled',
                        default => 'pending',
                    };
                    $record->blocked_from_status=null;
                }
            }
            $record->save();Audit::record($d['key'].'.'.$r->action,$record,collect($before)->except(['password','remember_token'])->all(),['status'=>$record->status,'is_active'=>$record->is_active]);
        });
        return back()->with('success',($d['key']==='students'?'Student account ':'Enrollment ').['suspend'=>'suspended.','activate'=>'activated.','block'=>'blocked.','unblock'=>'unblocked.'][$r->action]);
    }
    public function show(Request $r) {
        $d=$this->resource($r);$record=$this->record($r,$d);$base=$this->base($d);
        if($d['key']==='students'){
            $student=$record;$student->load(['enrollments.course']);
            return view('admin.student-show',compact('student'));
        }
        if($d['key']==='enrollments'){
            $enrollment=$record;$enrollment->load(['user','course']);$student=$enrollment->user;
            if(auth()->user()->canAccess('payments.view'))$enrollment->load('payments');
            if(auth()->user()->canAccess('documents.view'))$enrollment->load('documents');
            $history=DB::table('enrollment_revisions')->leftJoin('users','users.id','=','enrollment_revisions.changed_by')->where('enrollment_id',$enrollment->id)->select('enrollment_revisions.created_at','enrollment_revisions.reason','enrollment_revisions.previous_details','users.name as admin_name')->latest('enrollment_revisions.id')->limit(20)->get();
            return view('admin.enrollment-show',compact('enrollment','student','history'));
        }
        return view('admin.show',compact('d','record','base'));
    }

    public function studentFile(User $student,string $document) {
        abort_unless($student->is_student,404);
        abort_unless(auth()->user()->canAccess('students.view') || (auth()->user()->canAccess('enrollments.view') && $student->enrollments()->exists()),403);
        $keys=['photo'=>'photo_path','signature'=>'signature_path','qualification'=>'qualification_path'];
        abort_unless(isset($keys[$document]),404);$path=$student->profile[$keys[$document]]??null;
        abort_unless($path && !Str::contains($path,['..','\\']) && Storage::disk('local')->exists($path),404);
        $file=Storage::disk('local')->path($path);$root=rtrim(realpath(Storage::disk('local')->path('')),DIRECTORY_SEPARATOR);
        abort_unless(realpath($file) && str_starts_with(realpath($file),$root.DIRECTORY_SEPARATOR),404);
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file);
        abort_unless(in_array($mime,$document==='qualification'?['application/pdf','image/png','image/jpeg','image/webp']:['image/png','image/jpeg','image/webp']),404);
        $extension=['application/pdf'=>'pdf','image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$mime];
        return Storage::disk('local')->response($path,Str::slug($student->name).'-'.$document.'.'.$extension,['Content-Type'=>$mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'],'inline');
    }
    public function store(Request $r) { return $this->save($r,false); }
    public function update(Request $r) { return $this->save($r,true); }

    private function upload(Request $r,string $key,bool $public=false): ?string {
        if(!$r->hasFile($key))return null;
        if(!$public)return $r->file($key)->store('subjects','local');
        $file=$r->file($key);$name=Str::uuid().'.'.$file->extension();$dir=public_path('assets/uploads');if(!is_dir($dir))mkdir($dir,0755,true);$file->move($dir,$name);return 'assets/uploads/'.$name;
    }

    private function save(Request $r,bool $editing) {
        $d=$this->resource($r);$record=$editing?$this->record($r,$d):new $d['model'];$enrollment=null;
        if($d['key']==='enrollments')return $this->saveEnrollment($r,$record);
        $before=$record->exists?$record->getAttributes():[];
        $rules=[];
        foreach($d['fields'] as $key=>[$type,$label]){
            if(in_array($type,['student_image','student_document'])){$rules[$key]=['nullable','file',$type==='student_image'?'image':'mimes:pdf,jpg,jpeg,png,webp','mimes:'.($type==='student_image'?'jpg,jpeg,png,webp':'pdf,jpg,jpeg,png,webp'),'max:'.($type==='student_image'?'4096':'8192')];continue;}
            if(in_array($type,['image','pdf','public_pdf'])){$rules[$key]=['nullable','file',in_array($type,['pdf','public_pdf'])?'mimes:pdf':'mimes:jpg,jpeg,png,webp','max:'.($type==='pdf'||$type==='public_pdf'?'20480':'4096')];continue;}
            if($type==='checkbox'){$rules[$key]=['nullable','boolean'];continue;}
            if($type==='roles'){$rules[$key]=['nullable','array'];$rules[$key.'.*']=['integer','exists:roles,id'];continue;}
            if($type==='permissions'){$rules[$key]=['nullable','array'];$rules[$key.'.*']=[Rule::in(self::permissionsList())];continue;}
            if($type==='options'){$rules[$key]=['required','array','size:4'];$rules[$key.'.*']=['required','string','max:2000'];continue;}
            $rule=['nullable'];
            if($key===$d['label']||in_array($type,['category','course','subject','student','answer']))$rule=['required'];
            if(in_array($type,['category','course','subject','student']))$rule[]='exists:'.['category'=>'categories','course'=>'courses','subject'=>'subjects','student'=>'users'][$type].',id';
            elseif($type==='number')$rule=array_merge($rule,['numeric','min:0','max:999999999']);
            elseif($type==='answer')$rule=array_merge($rule,['integer','between:0,3']);
            elseif($type==='date')$rule[]='date';
            elseif($type==='email')$rule=array_merge(['required'],['email','max:254',Rule::unique('users','email')->ignore($record->id)]);
            elseif($type==='password')$rule=array_merge($editing?['nullable']:['required'],['string','min:8','max:128']);
            elseif($type==='url')$rule=array_merge($rule,['url','max:2000']);
            else $rule=array_merge($rule,['string','max:'.($type==='rich'?'150000':($type==='textarea'?'15000':'255'))]);
            if($key==='slug')$rule=['nullable','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/','max:190'];
            if($key==='pass_percentage')$rule=['required','numeric','between:0,100'];
            if($key==='marks')$rule=['required','numeric','min:0.01','max:10000'];
            if($key==='code')$rule=['nullable','string','max:100',Rule::unique('courses','code')->ignore($record->id)];
            if($key==='mobile')$rule=['nullable','regex:/^\+[1-9][0-9]{6,14}$/',Rule::unique('users','mobile')->ignore($record->id)];
            if($key==='profile.dob')$rule=['nullable','date','before_or_equal:today'];
            if($type==='gender')$rule=['nullable',Rule::in(['Male','Female','Other','Others'])];
            if($key==='profile.country_code')$rule=['nullable','regex:/^\+?[1-9][0-9]{0,3}$/'];
            if(in_array($key,['country','profile.country']))$rule=['nullable','regex:/^[A-Za-z]{2}$/'];
            if($key==='status')$rule=['required',Rule::in(['draft','published'])];
            $rules[$key]=$rule;
        }
        if($d['seo']){$rules+=['seo'=>['nullable','array'],'seo.title'=>['nullable','string','max:255'],'seo.description'=>['nullable','string','max:500'],'seo.keywords'=>['nullable','string','max:2000'],'seo.canonical'=>['nullable','url','regex:~^https?://~i','max:2000'],'seo.robots'=>['nullable',Rule::in(['index,follow','noindex,nofollow'])],'seo_image_upload'=>['nullable','image','mimes:png,jpg,jpeg,webp','max:4096']];}
        if($d['type']==='homepage')$rules['data.button_url']=['nullable','string','max:2000','regex:~^(?:/(?!/)|https?://)~i'];
        if ($d['type'] === ContentEntry::HERO_SLIDE) {
            $rules['image'][0] = $record->image ? 'nullable' : 'required';
            $rules['sort_order'] = ['nullable', 'integer', 'min:0', 'max:999999999'];
            $rules['data.link'] = ['bail', 'required', 'string', 'max:2000', function ($attribute, $value, $fail) {
                $sitePath = str_starts_with($value, '/') && !str_starts_with($value, '//');
                $webUrl = preg_match('~^https?://~i', $value) && filter_var($value, FILTER_VALIDATE_URL);
                if ((!$sitePath && !$webUrl) || str_contains($value, '\\') || preg_match('/[\x00-\x20\x7f]/', $value)) {
                    $fail('Enter a site path starting with / or a full http:// or https:// link.');
                }
            }];
        }
        if (in_array($d['key'], ['courses','subjects','pages'])) $rules['content_mode'] = ['sometimes','required',Rule::in(['visual','html'])];
        $valid=$r->validate($rules);
        if ($d['key'] === 'pages') {
            $pageSlug = ($valid['slug'] ?? null) ?: Str::slug($valid['title']);
            if ($pageSlug === '' || (($pageSlug !== $record->slug || !$record->exists) && \App\Support\PageUrls::isReserved($pageSlug))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['slug'=>'This URL is reserved for the website. Choose another page slug.']);
            }
        }
        if(in_array($d['key'],['students','users'])){
            if($editing&&$record->id===auth()->id()&&!$r->boolean('is_active'))return back()->withErrors(['is_active'=>'You cannot deactivate your own account.'])->withInput();
            if($d['key']==='users'&&$r->has('roles_present'))$this->allow('roles.edit');
            if($record->exists&&$record->roles()->where('slug','super-admin')->exists()){
                abort_unless(auth()->user()->roles()->where('slug','super-admin')->exists(),403);
                $remaining=Role::where('slug','super-admin')->first()?->users()->where('users.id','!=',$record->id)->where('is_active',true)->count()??0;
                $superId=Role::where('slug','super-admin')->value('id');
                if(!$remaining&&(!$r->boolean('is_active')||($r->has('roles_present')&&!in_array($superId,$valid['role_ids']??[]))))return back()->withErrors(['role_ids'=>'Keep at least one active super administrator.'])->withInput();
            }
        }
        if($d['key']==='roles'&&($record->slug==='super-admin'||($valid['slug']??'')==='super-admin'))abort_unless(auth()->user()->roles()->where('slug','super-admin')->exists(),403);
        DB::transaction(function()use($r,$d,$record,$valid,$before,$editing){
            $data=$record->data??[];$profile=$record->profile??[];
            $customHtml = in_array($d['key'], ['courses','subjects','pages']) && ($valid['content_mode'] ?? $record->content_mode ?? 'visual') === 'html';
            foreach($d['fields'] as $key=>[$type,$label]){
                if(in_array($type,['roles','permissions']))continue;
                if(in_array($type,['student_image','student_document'])){if($r->hasFile($key))data_set($profile,substr($key,8),$r->file($key)->store('students','local'));continue;}
                if(in_array($type,['image','pdf','public_pdf'])){if($path=$this->upload($r,$key,$type!=='pdf')){if(str_starts_with($key,'data.'))data_set($data,substr($key,5),$path);else $record->{$key}=$path;}continue;}
                if($type==='checkbox'){$record->{$key}=$r->boolean($key);continue;}
                if($type==='password'){if(!empty($valid[$key])){$record->password=Hash::make($valid[$key]);}continue;}
                $value=data_get($valid,$key);if($key==='sort_order')$value=$value??0;
                if ($type === 'rich') {
                    $value ??= '';
                    if (!$customHtml || $key !== 'content') $value = in_array($d['key'], ['courses','subjects','pages']) && $key === 'content' ? \App\Services\CourseContentHtml::clean($value) : Html::clean($value);
                }
                if(in_array($key,['country','profile.country']))$value=$value?strtoupper($value):null;
                if($key==='email')$value=strtolower($value);
                if(str_starts_with($key,'data.'))data_set($data,substr($key,5),$value);
                elseif(str_starts_with($key,'profile.'))data_set($profile,substr($key,8),$value);
                else $record->{$key}=$value;
            }
            if($d['type']){$record->type=$d['type'];$record->data=$data;}
            if ($d['type'] === ContentEntry::HERO_SLIDE && !$editing) $record->slug = (string) Str::uuid();
            if(in_array($d['key'],['students','users'])){$record->profile=$profile;$record->is_student=$d['key']==='students';}
            if($d['key']==='roles')$record->permissions=$valid['permissions']??[];
            if(isset($d['fields']['slug'])){$slug=$record->slug?:Str::slug($record->{$d['label']});$query=$this->query($d)->where('slug',$slug);if($record->exists)$query->where('id','!=',$record->id);if($query->exists())$slug.='-'.Str::lower(Str::random(5));$record->slug=$slug;}
            if($d['seo']){$seo=$valid['seo']??[];$seo['keywords']=$this->normalizeKeywords($seo['keywords']??null);if($path=$this->upload($r,'seo_image_upload',true))$seo['image']=$path;else if(isset($record->seo['image']))$seo['image']=$record->seo['image'];$record->seo=$seo;}
            if(in_array($d['key'],['courses'])||$d['type'])$record->published_by=auth()->id();
            if (in_array($d['key'], ['courses','subjects','pages'])) $record->content_mode = $valid['content_mode'] ?? $record->content_mode ?? 'visual';
            if($d['key']==='courses'){
                if(!$record->code)$record->code='NCSA-'.Str::upper(Str::random(8));
                if($record->enrollment_enabled){
                    $subjects=$record->exists?$record->subjects()->where('is_published',true)->with('questions')->get():collect();
                    $ready=$subjects->isNotEmpty()&&$subjects->every(fn($s)=>$s->pdf_path&&Storage::disk('local')->exists($s->pdf_path)&&$s->questions->isNotEmpty());
                    if(!$ready)throw \Illuminate\Validation\ValidationException::withMessages(['enrollment_enabled'=>'Add at least one published subject, a PDF for each, and MCQ questions before enabling enrollment.']);
                    if($record->price_inr===null||$record->price_inr<=0)throw \Illuminate\Validation\ValidationException::withMessages(['price_inr'=>'Enter a positive India price before enabling enrollment.']);
                }
                if($editing)$record->revision=(int)$record->revision+1;
            }
            $record->save();
            if($d['key']==='courses'&&$editing&&isset($before['category_id'])&&(int)$before['category_id']!==(int)$record->category_id)$record->categories()->sync([$record->category_id]);
            if ($d['key'] === 'pages') {
                $redirects = Settings::get('public_slug_redirects', []);
                $previousRedirects = $redirects;
                $newPath = \App\Support\PageUrls::path($record->slug);
                unset($redirects[$newPath], $redirects['pages/'.$record->slug]);
                if ($editing && !empty($before['slug']) && $before['slug'] !== $record->slug) {
                    $oldPaths = [\App\Support\PageUrls::path($before['slug']), 'pages/'.$before['slug']];
                    foreach ($redirects as $from => $to) if (in_array(ltrim($to, '/'), $oldPaths, true)) $redirects[$from] = $newPath;
                    foreach ($oldPaths as $oldPath) $redirects[$oldPath] = $newPath;
                }
                if ($redirects !== $previousRedirects) Settings::set('public_slug_redirects', $redirects);
            } elseif($editing&&!empty($before['slug'])&&isset($d['fields']['slug'])&&$before['slug']!==$record->slug){
                $prefix=['courses'=>'courses/','course-categories'=>'course-categories/','notices'=>'notices/','jobs'=>'jobs/','gallery-albums'=>'gallery/'][$d['key']]??null;
                if($prefix){$oldPath=$prefix.$before['slug'];$newPath=$prefix.$record->slug;$redirects=Settings::get('public_slug_redirects',[]);unset($redirects[$newPath]);foreach($redirects as$from=>$to)if($to===$oldPath)$redirects[$from]=$newPath;$redirects[$oldPath]=$newPath;Settings::set('public_slug_redirects',$redirects);}
            }
            if($d['key']==='users'&&$r->has('roles_present')){
                $roleIds=$valid['role_ids']??[];
                if(!auth()->user()->roles()->where('slug','super-admin')->exists())$roleIds=Role::whereIn('id',$roleIds)->where('slug','!=','super-admin')->pluck('id')->all();
                $record->roles()->sync($roleIds);
            }
            Audit::record($d['key'].($editing?'.updated':'.created'),$record,collect($before)->except(['password','remember_token'])->all(),collect($record->getAttributes())->except(['password','remember_token'])->all());
        });
        return redirect(url($enrollment?'admin/enrollments/'.$enrollment->id:$this->base($d).'/'.$record->id))->with('success',$d['key']==='students'?'Student details updated successfully.':'Changes saved successfully.');
    }

    public function destroy(Request $r){
        $d=$this->resource($r);$record=$this->record($r,$d);
        app(\App\Services\AdminRecordDeletion::class)->delete($d['key'],$record);
        return redirect(url($this->base($d)))->with('success','Record deleted.');
    }

    public function archive(Request $r){
        $d=$this->resource($r);abort_unless(in_array($d['key'],['users','students','enrollments','courses','course-categories','subjects'])||$d['type'],404);$record=$this->record($r,$d);$before=$record->getAttributes();
        if(in_array($d['key'],['users','students'])){abort_if($record->id===auth()->id(),422,'You cannot deactivate yourself.');abort_if($record->roles()->where('slug','super-admin')->exists(),422,'Super administrators must be changed through the account form.');$record->update(['is_active'=>false]);}
        elseif($d['key']==='enrollments')$record->update(['blocked_from_status'=>$record->status==='suspended'?$record->blocked_from_status:$record->status,'status'=>'suspended']);
        elseif($d['type'])$record->update(['status'=>'draft']);
        elseif(in_array($d['key'],['courses','course-categories','subjects']))$record->update(['is_published'=>false]+($d['key']==='courses'?['enrollment_enabled'=>false]:[]));
        Audit::record($d['key'].'.archived',$record,collect($before)->except(['password','remember_token'])->all(),[]);
        return redirect(url($this->base($d)))->with('success','Record archived.');
    }

    private function operationDefinition(string $key): array {
        $map=['payments'=>[Payment::class,'Payments','payments.view',['user_id','enrollment_id','method','reference','currency','amount','status','paid_at']], 'exam-attempts'=>[ExamAttempt::class,'Exam attempts','exams.manage',['registration_number','student_name','course_name','subject_id','status','obtained_marks','total_marks']], 'results'=>[Enrollment::class,'Results','results.manage',['registration_number','user_id','course_id','status']], 'documents'=>[Document::class,'Issued documents','documents.manage',['serial','enrollment_id','type','status']], 'audit-logs'=>[AuditLog::class,'Audit history','audit.view',['user_id','action','subject_type','created_at']], 'mail-deliveries'=>[MailDelivery::class,'Email delivery','settings.manage',['to','subject','status','attempts']]];
        abort_unless(isset($map[$key]),404);[$model,$title,$permission,$columns]=$map[$key];$this->allow($key.'.'.(request()->route()->getActionMethod()==='destroyOperation'?'delete':'view'));return compact('key','model','title','permission','columns');
    }
    public function destroyOperation(Request $r) {
        $d=$this->operationDefinition($r->route('operation'));
        $record=$d['model']::findOrFail($r->route('record'));
        app(\App\Services\AdminRecordDeletion::class)->delete($d['key'],$record);
        return redirect(url('admin/'.$d['key']))->with('success','Record deleted.');
    }

    public function deleteListedRecord(Request $r) {
        $module=$r->route('deleteModule');
        $this->allow($module.'.delete');
        $models=['daily-operations'=>LeadCall::class,'form-leads'=>ContentEntry::class,'hardcopy-requests'=>HardcopyRequest::class];
        abort_unless(isset($models[$module]),404);
        $query=$models[$module]::query();
        if($module==='form-leads')$query->where('type','enquiry');
        $record=$query->findOrFail($r->route('record'));
        app(\App\Services\AdminRecordDeletion::class)->delete($module,$record);
        $path=in_array($module,['daily-operations','form-leads'])?'leads/'.$module:$module;
        return redirect(url('admin/'.$path))->with('success','Record deleted.');
    }

    public function deleteMedia(string $filename) {
        $this->allow('media.delete');
        $directory=realpath(public_path('assets/uploads'));
        $path=realpath(public_path('assets/uploads/'.$filename));
        abort_unless($directory&&$path&&is_file($path)&&strcasecmp(dirname($path),$directory)===0,404);
        abort_unless(unlink($path),500,'The file could not be deleted.');
        Audit::record('media.deleted',null,[],['filename'=>$filename]);
        return redirect(url('admin/media'))->with('success','File deleted.');
    }



    public function operations(Request $r) {
        $d=$this->operationDefinition($r->route('operation'));$q=$d['model']::query();$filters=[];
        if($d['key']==='results')$q->whereHas('attempts',fn($q)=>$q->where('status','submitted'));
        if(in_array($d['key'],['results','exam-attempts'])){
            $valid=$r->validate([
                'registration_number'=>['nullable','string','max:100'],
                'user_id'=>['nullable','integer',Rule::exists('users','id')->where('is_student',true)],
                'course_id'=>['nullable','integer','exists:courses,id'],
            ]);
            $applyFilters=function($query)use($valid){
                if(!empty($valid['registration_number']))$query->where('registration_number','like','%'.trim($valid['registration_number']).'%');
                if(!empty($valid['user_id']))$query->where('user_id',$valid['user_id']);
                if(!empty($valid['course_id']))$query->where('course_id',$valid['course_id']);
            };
            if($d['key']==='results')$q->where($applyFilters);
            else $q->whereHas('enrollment',$applyFilters);
            $filters=['students'=>User::where('is_student',true)->orderBy('name')->get(['id','name','email']),'courses'=>Course::orderBy('name')->get(['id','name','code'])];
        }
        $relations=['payments'=>['user','enrollment.user'],'exam-attempts'=>['enrollment.user','enrollment.course','subject'],'results'=>['user','course'],'documents'=>['enrollment.user'],'audit-logs'=>['user']];
        if(isset($relations[$d['key']]))$q->with($relations[$d['key']]);
        $records=$q->latest()->paginate(25)->withQueryString();$base='admin/'.$d['key'];
        return view('admin.operations',compact('d','records','base','filters'));
    }

    public function operationShow(Request $r) {
        $d=$this->operationDefinition($r->route('operation'));$record=$d['model']::findOrFail($r->route('record'));
        $summary=null;$availableDocuments=collect();
        $canDownloadDocument = $d['key'] === 'documents' && app(DocumentService::class)->canRender($record);
        if($d['key']==='results'){
            $record->load(['user','course']);$summary=app(AcademicService::class)->summary($record);
            if(auth()->user()->canAccess('documents.view')){
                $documents = app(DocumentService::class);
                $availableDocuments = $record->documents()->where('status', 'current')
                    ->whereIn('type', ['marksheet', 'certificate'])->orderByDesc('revision')->get()->toBase()
                    ->unique('type')->filter(fn (Document $document) => $documents->canRender($document))->keyBy('type');
            }
        }
        return view('admin.operation-show',compact('d','record','summary','availableDocuments','canDownloadDocument'));
    }
    public function editMarks(Enrollment $enrollment,Subject $subject){$this->allow('results.edit');$attempt=ExamAttempt::where('enrollment_id',$enrollment->id)->where('subject_id',$subject->id)->where('status','submitted')->firstOrFail();return view('admin.marks',compact('enrollment','subject','attempt'));}
    public function updateMarks(Request $r,Enrollment $enrollment,Subject $subject){
        $this->allow('results.edit');if($r->boolean('send_email'))$this->allow('documents.edit');$valid=$r->validate(['obtained_marks'=>['required','numeric','min:0'],'reason'=>['required','string','min:10','max:2000'],'send_email'=>['nullable','boolean']]);
        DB::transaction(function()use($enrollment,$subject,$valid){$a=ExamAttempt::where('enrollment_id',$enrollment->id)->where('subject_id',$subject->id)->lockForUpdate()->firstOrFail();abort_unless($a->status==='submitted',422);if($valid['obtained_marks']>$a->total_marks)throw \Illuminate\Validation\ValidationException::withMessages(['obtained_marks'=>'Marks cannot exceed '.$a->total_marks]);$old=$a->obtained_marks;MarkAdjustment::create(['exam_attempt_id'=>$a->id,'user_id'=>auth()->id(),'previous_marks'=>$old,'new_marks'=>$valid['obtained_marks'],'reason'=>$valid['reason']]);$a->update(['obtained_marks'=>$valid['obtained_marks']]);Audit::record('result.marks_adjusted',$a,['obtained_marks'=>$old],['obtained_marks'=>$a->obtained_marks,'reason'=>$valid['reason']]);});
        $message = 'Marks adjusted and document eligibility recalculated.';
        $summary = app(AcademicService::class)->summary($enrollment);
        if ($summary['complete']) {
            if ($enrollment->isFullyPaid()) {
                app(DocumentService::class)->regenerate($enrollment);
                if ($r->boolean('send_email')) app(DocumentService::class)->send($enrollment);
            } else {
                $enrollment->documents()->where('status', 'current')->update(['status' => 'superseded']);
                if (!$summary['passed']) {
                    $enrollment->documents()->where('type', 'certificate')->update(['status' => 'revoked']);
                }
                $message = 'Marks adjusted. Document issuance requires full payment.';
            }
        }
        return redirect(url('admin/results/'.$enrollment->id))->with('success', $message);
    }
    public function regenerate(Enrollment $enrollment){$this->allow('documents.add');app(DocumentService::class)->regenerate($enrollment);Audit::record('documents.regenerated',$enrollment);return back()->with('success','Documents regenerated.');}
    public function downloadDocument(Document $document, string $variant = 'original')
    {
        $this->allow('documents.view');
        $documents = app(DocumentService::class);
        abort_unless($documents->canRender($document), 404, 'This document has no complete issued record to generate a PDF.');

        $provisional = $variant === 'provisional';
        $pdf = $provisional ? $documents->provisionalPdf($document) : $documents->originalPdf($document);
        $filename = $document->serial.($provisional ? '-provisional.pdf' : '.pdf');
        $headers = ['Cache-Control' => 'private, no-store', 'Content-Type' => 'application/pdf'];
        Audit::record('document.downloaded', $document, [], ['variant' => $variant]);
        return response()->streamDownload(static fn () => print $pdf, $filename, $headers);
    }
    public function sendDocument(Document $document)
    {
        $this->allow('documents.edit');
        abort_unless($document->status === 'current', 422, 'Only current documents can be emailed.');
        abort_unless(app(DocumentService::class)->send($document->enrollment), 422, 'This enrollment has no eligible documents to email.');
        Audit::record('document.email_requested', $document);
        return back()->with('success', 'Provisional documents queued for email.');
    }
    public function retryMail(MailDelivery $delivery){$this->allow('mail-deliveries.edit');abort_unless($delivery->status==='failed',422);$delivery->update(['status'=>'queued','last_error'=>null]);Audit::record('mail.retry_requested',$delivery);return back()->with('success','Email returned to the delivery queue.');}

    private function normalizeKeywords(?string $value): string
    {
        return collect(explode(',', $value ?? ''))->map(fn($keyword)=>trim($keyword))->filter(fn($keyword)=>$keyword!=='')->unique(fn($keyword)=>mb_strtolower($keyword))->implode(', ');
    }

    private function settingGroups():array{return [
        'general'=>['Company and branding',['company_name'=>'Company name','tagline'=>'Tagline','logo'=>'Logo image']],
        'contact'=>['Contact and social links',['phone'=>'Telephone / mobile','email'=>'Public email','address'=>'Office address','registered_address'=>'Registered address','facebook_url'=>'Facebook URL','instagram_url'=>'Instagram URL','youtube_url'=>'YouTube URL','linkedin_url'=>'LinkedIn URL']],
        'homepage'=>['Homepage settings',['homepage_announcement'=>'Scrolling announcement text']],
        'footer'=>['Footer',['footer_text'=>'Footer description','copyright_text'=>'Copyright line']],
        'seo'=>['Default SEO',['seo_title'=>'Default page title','seo_description'=>'Default meta description','seo_keywords'=>'Focus Keywords (comma separated)','seo_image'=>'Default sharing image']],
        'razorpay'=>['Razorpay payment gateway',['razorpay_mode'=>'Mode (test or live)','razorpay_key_id'=>'Key ID','razorpay_key_secret'=>'Key secret','razorpay_webhook_secret'=>'Webhook signing secret','razorpay_minimum_first_payment_percent'=>'Minimum first payment (%)']],
        'mail'=>['SMTP and email',['smtp_host'=>'SMTP host','smtp_port'=>'SMTP port','smtp_username'=>'SMTP username','smtp_password'=>'SMTP password','smtp_encryption'=>'Encryption (tls, ssl or blank)','mail_from_address'=>'Sender email','mail_from_name'=>'Sender name']],
        'learning'=>['Learning and examinations',['default_pass_percentage'=>'Default subject pass percentage']],
        'documents'=>['Document branding',['certificate_signatory'=>'Signatory name','certificate_signature'=>'Signature image','certificate_seal'=>'Seal image','certificate_title'=>'Certificate title','certificate_text'=>'Certificate wording','marksheet_footer'=>'Marksheet footer']]
    ];}
    public function settings(Request $r,string $group){
        $this->allow($group==='documents'?'document-templates.'.($r->isMethod('patch')?'edit':'view'):'settings.'.$group.'.'.($r->isMethod('patch')?'edit':'view'));$groups=$this->settingGroups();abort_unless(isset($groups[$group]),404);[$title,$fields]=$groups[$group];
        if($r->isMethod('patch')){
            $rules=[];foreach($fields as $key=>$label){$rules[$key]=in_array($key,['logo','seo_image','certificate_signature','certificate_seal'])?['nullable','image','mimes:png,jpg,jpeg,webp','max:4096']:['nullable','string','max:'.(str_contains($key,'text')||str_contains($key,'description')||$key==='address'?'10000':'2000')];}
            if($group==='contact'){
                $rules['email']=['nullable','email','max:254'];$rules['phone']=['nullable','string','max:30'];
                foreach(['facebook_url','instagram_url','youtube_url','linkedin_url']as$key)$rules[$key]=['nullable','url','regex:~^https?://~i','max:2000'];
            }
            if ($group === 'homepage') {
                $rules['homepage_announcement'] = ['nullable', 'string', 'max:500'];
            }
            if ($group === 'razorpay') {
                $rules['razorpay_mode'] = ['required', Rule::in(['test', 'live'])];
                $rules['razorpay_minimum_first_payment_percent'] = ['sometimes', 'required', 'integer', 'between:1,100'];
            }
            if($group==='mail'){$rules['smtp_port']=['nullable','integer','between:1,65535'];$rules['smtp_encryption']=['nullable',Rule::in(['tls','ssl'])];$rules['mail_from_address']=['nullable','email'];}
            if($group==='learning')$rules['default_pass_percentage']=['required','numeric','between:0,100'];$valid=$r->validate($rules);
            foreach($fields as $key=>$label){if($key==='razorpay_minimum_first_payment_percent'&&!isset($valid[$key]))continue;$secret=in_array($key,['razorpay_key_secret','razorpay_webhook_secret','smtp_password']);if($secret&&empty($valid[$key]))continue;$value=$valid[$key]??'';if($key==='seo_keywords')$value=$this->normalizeKeywords($value);if(in_array($key,['logo','seo_image','certificate_signature','certificate_seal'])){if(!$r->hasFile($key))continue;$value=$this->upload($r,$key,true);}Settings::set($key,$value,$secret);}
            Audit::record('settings.'.$group.'.updated',null,[],['keys'=>array_keys($fields)]);return back()->with('success','Settings saved.');
        }
        return view('admin.settings',compact('group','title','fields'));
    }
    public function documentTemplates(Request $r,?string $template=null){$this->allow('document-templates.'.($r->isMethod('patch')?'edit':'view'));if($template)abort_unless(in_array($template,['marksheet','certificate']),404);if($r->isMethod('patch')){$valid=$r->validate(['certificate_signatory'=>'nullable|string|max:255','certificate_title'=>'nullable|string|max:255','certificate_text'=>'nullable|string|max:5000','marksheet_footer'=>'nullable|string|max:3000','certificate_signature'=>'nullable|image|mimes:png,jpg,jpeg,webp|max:4096','certificate_seal'=>'nullable|image|mimes:png,jpg,jpeg,webp|max:4096']);foreach($valid as$key=>$value){if($r->hasFile($key))$value=$this->upload($r,$key,true);Settings::set($key,$value);}Audit::record('document_template.updated',null,[],['template'=>$template]);return back()->with('success','Document template saved.');}$group='documents';[$title,$fields]=$this->settingGroups()['documents'];return view('admin.settings',compact('group','title','fields','template'));}
    public function testMail(Request $r){$this->allow('settings.mail.edit');MailOutbox::queue(auth()->user()->email,'NCSA email configuration test','general',['message'=>'Your NCSA email delivery configuration is working.'],auth()->id());return back()->with('success','Test email queued. Check email delivery for its status.');}
    public function permissions(){ $this->allow('roles.view');$permissions=self::permissionsList();return view('admin.permissions',compact('permissions')); }
    public function editorUpload(Request $r) {
        abort_unless(collect(['courses.add','courses.edit','subjects.add','subjects.edit','pages.add','pages.edit'])->contains(fn($permission)=>$r->user()->canAccess($permission)),403);
        $types=['image'=>['mimes:jpg,jpeg,png,webp,gif','max:4096'],'video'=>['mimes:mp4,webm,ogv','max:51200'],'attachment'=>['mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip','max:20480']];
        $kind=$r->validate(['kind'=>['required','string',Rule::in(array_keys($types))]])['kind'];
        $r->validate(['file'=>array_merge(['required','file'],$types[$kind])]);
        $name=$r->file('file')->getClientOriginalName();
        $path=$this->upload($r,'file',true);
        Audit::record('course_editor.asset_uploaded',null,[],['kind'=>$kind,'path'=>$path]);
        return response()->json(['url'=>asset($path),'name'=>$name]);
    }

    public function media(Request $r){$this->allow('media.'.($r->isMethod('post')?'add':'view'));if($r->isMethod('post')){$r->validate(['image'=>'required|image|mimes:png,jpg,jpeg,webp|max:4096']);$path=$this->upload($r,'image',true);Audit::record('media.uploaded',null,[],['path'=>$path]);if($r->expectsJson())return response()->json(['url'=>asset($path)]);return back()->with('success','Image uploaded.')->with('uploaded_image',asset($path));}$images=glob(public_path('assets/uploads/*'))?:[];$images=array_reverse($images);return view('admin.media',compact('images'));}
    public function galleryImages(Request $r,ContentEntry $album,?string $image=null){
        $this->allow('gallery-albums.'.($r->isMethod('post')||$r->is('*/images/create')?'add':($r->isMethod('patch')||$r->is('*/edit')?'edit':'view')));abort_unless($album->type==='gallery',404);
        if($r->isMethod('post')){$r->validate(['images'=>'required|array|max:20','images.*'=>'required|image|mimes:png,jpg,jpeg,webp|max:4096','caption'=>'nullable|string|max:255']);$data=$album->data??[];foreach($r->file('images') as$file){$name=Str::uuid().'.'.$file->extension();$dir=public_path('assets/uploads');if(!is_dir($dir))mkdir($dir,0755,true);$file->move($dir,$name);$data['images'][]=['path'=>'assets/uploads/'.$name,'caption'=>$r->caption??''];}$album->update(['data'=>$data]);Audit::record('gallery.images_added',$album);return redirect(url('admin/gallery-albums/'.$album->id.'/images'))->with('success','Album images added.');}
        $images=$album->data['images']??[];$selectedImage=null;
        if($image!==null){abort_unless(isset($images[(int)$image]),404);$selectedImage=is_array($images[(int)$image])?$images[(int)$image]:['path'=>$images[(int)$image],'caption'=>''];}
        if($r->isMethod('patch')){$r->validate(['caption'=>'nullable|string|max:255','replacement'=>'nullable|image|mimes:png,jpg,jpeg,webp|max:4096']);$data=$album->data??[];$selectedImage['caption']=$r->caption??'';if($path=$this->upload($r,'replacement',true))$selectedImage['path']=$path;$data['images'][(int)$image]=$selectedImage;$album->update(['data'=>$data]);Audit::record('gallery.image_updated',$album);return redirect(url('admin/gallery-albums/'.$album->id.'/images'))->with('success','Photograph updated.');}
        return view('admin.gallery-images',compact('album','images','selectedImage','image'));
    }
    public function deleteGalleryImage(Request $r,ContentEntry $album,string $image){$this->allow('gallery-albums.delete');abort_unless($album->type==='gallery',404);$data=$album->data??[];abort_unless(isset($data['images'][(int)$image]),404);unset($data['images'][(int)$image]);$data['images']=array_values($data['images']);$album->update(['data'=>$data]);Audit::record('gallery.image_removed',$album);return back()->with('success','Image removed from album.');}
    public function profile(Request $r){if($r->isMethod('patch')){$valid=$r->validate(['name'=>'required|string|max:255','email'=>['required','email',Rule::unique('users')->ignore(auth()->id())]]);auth()->user()->update($valid);return back()->with('success','Profile updated.');}$user=auth()->user();return view('admin.profile',compact('user'));}
}

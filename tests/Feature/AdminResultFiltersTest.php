<?php

namespace Tests\Feature;

use App\Models\{User,Role,Category,Course,Subject,Enrollment,ExamAttempt,Document};
use App\Services\{AcademicService,Settings};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Storage};
use Tests\TestCase;

class AdminResultFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        Storage::fake('local');Settings::clear();
    }

    private function user(string $name,string $email,bool $student=true): User
    {
        return User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make('Private1234'),'is_student'=>$student,'is_active'=>true,'must_change_password'=>false]);
    }

    private function staff(array $permissions): User
    {
        $staff=$this->user('Results Operator',uniqid().'@example.test',false);
        $role=Role::create(['name'=>'Results operator','slug'=>'operator-'.uniqid(),'permissions'=>$permissions]);
        $staff->roles()->attach($role);
        return $staff;
    }

    private function course(Category $category,string $code): Course
    {
        return Course::create(['category_id'=>$category->id,'name'=>'Course '.$code,'slug'=>'course-'.strtolower($code),'code'=>$code,'price_inr'=>100,'pass_percentage'=>40]);
    }

    private function enrollment(User $student,Course $course,string $registration,string $attemptStatus='submitted'): Enrollment
    {
        $subject=Subject::create(['course_id'=>$course->id,'title'=>'Subject '.$registration,'slug'=>'subject-'.strtolower($registration)]);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>$registration,'status'=>'enrolled','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>['name'=>$course->name,'code'=>$course->code,'pass_percentage'=>40,'subjects'=>[['id'=>$subject->id,'title'=>$subject->title,'questions'=>[['marks'=>10]]]]]]);
        ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'status'=>$attemptStatus,'question_snapshot'=>[],'obtained_marks'=>8,'total_marks'=>10,'submitted_at'=>$attemptStatus==='submitted'?now():null]);
        return $enrollment;
    }

    private function filterFixture(): array
    {
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);
        $studentA=$this->user('Alice Filter','alice@example.test');$studentB=$this->user('Bob Filter','bob@example.test');
        $courseA=$this->course($category,'FILTER-A');$courseB=$this->course($category,'FILTER-B');
        $a=$this->enrollment($studentA,$courseA,'REG-SOUTH-001');
        $b=$this->enrollment($studentA,$courseB,'REG-NORTH-002');
        $c=$this->enrollment($studentB,$courseA,'REG-SOUTH-003');
        $d=$this->enrollment($studentB,$courseB,'REG-EAST-004');
        $pendingStudent=$this->user('Pending Filter','pending@example.test');
        $pending=$this->enrollment($pendingStudent,$courseA,'REG-SOUTH-005','in_progress');
        return compact('studentA','studentB','courseA','courseB','a','b','c','d','pending');
    }

    private function assertEnrollmentRows(string $operation,array $query,array $expected): void
    {
        $response=$this->get('/admin/'.$operation.($query?'?'.http_build_query($query):''))->assertOk();
        $records=$response->viewData('records');
        $actual=$records->getCollection()->map(fn($record)=>(int)($operation==='results'?$record->id:$record->enrollment_id))->sort()->values()->all();
        $ids=array_map(fn($enrollment)=>(int)$enrollment->id,$expected);sort($ids);
        $this->assertSame($ids,$actual);
    }

    public function test_results_and_exam_attempts_filter_by_registration_student_and_course_and_combine_with_and(): void
    {
        $f=$this->filterFixture();$this->actingAs($this->staff(['results.manage','exams.manage']));
        foreach(['results','exam-attempts'] as $operation){
            $south=[$f['a'],$f['c']];if($operation==='exam-attempts')$south[]=$f['pending'];
            $this->assertEnrollmentRows($operation,['registration_number'=>'SOUTH'],$south);
            $this->assertEnrollmentRows($operation,['user_id'=>$f['studentA']->id],[$f['a'],$f['b']]);
            $courseA=[$f['a'],$f['c']];if($operation==='exam-attempts')$courseA[]=$f['pending'];
            $this->assertEnrollmentRows($operation,['course_id'=>$f['courseA']->id],$courseA);
            $this->assertEnrollmentRows($operation,['registration_number'=>'SOUTH','user_id'=>$f['studentA']->id,'course_id'=>$f['courseA']->id],[$f['a']]);
            $this->assertEnrollmentRows($operation,['registration_number'=>'NORTH','user_id'=>$f['studentB']->id,'course_id'=>$f['courseA']->id],[]);
        }
        $this->assertEnrollmentRows('results',[],[$f['a'],$f['b'],$f['c'],$f['d']]);
    }

    public function test_filters_are_validated_and_do_not_change_operation_permissions(): void
    {
        $this->actingAs($this->staff(['results.manage','exams.manage']));
        $cases=[['registration_number'=>['bad']],['user_id'=>['bad']],['course_id'=>['bad']],['user_id'=>'not-an-id'],['course_id'=>'not-an-id'],['user_id'=>999999],['course_id'=>999999]];
        foreach(['results','exam-attempts'] as $operation)foreach($cases as $query){
            $this->getJson('/admin/'.$operation.'?'.http_build_query($query))->assertStatus(422)->assertJsonValidationErrors(array_keys($query));
        }
        $this->actingAs($this->staff(['results.manage']))->get('/admin/results')->assertOk();
        $this->get('/admin/exam-attempts')->assertForbidden();
        $this->actingAs($this->staff(['exams.manage']))->get('/admin/exam-attempts')->assertOk();
        $this->get('/admin/results')->assertForbidden();
        $student=$this->user('Unauthorized Student','unauthorized@example.test');
        $this->actingAs($student)->get('/admin/results')->assertForbidden();
        $this->get('/admin/exam-attempts')->assertForbidden();
    }

    public function test_pagination_keeps_selected_filters_on_both_operations(): void
    {
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);$student=$this->user('Paging Student','paging@example.test');
        $first=null;
        for($index=1;$index<=28;$index++){
            $course=$this->course($category,'PAGE-'.$index);
            $enrollment=$this->enrollment($student,$course,'PAGE-REG-'.$index);
            if(!$first)$first=$enrollment;
        }
        for($index=1;$index<=28;$index++){
            $subject=Subject::create(['course_id'=>$first->course_id,'title'=>'Extra page subject '.$index,'slug'=>'extra-page-'.$index]);
            ExamAttempt::create(['enrollment_id'=>$first->id,'subject_id'=>$subject->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>8,'total_marks'=>10,'submitted_at'=>now()]);
        }
        $this->actingAs($this->staff(['results.manage','exams.manage']));
        foreach(['results','exam-attempts'] as $operation){
            $query=['registration_number'=>'PAGE-REG','user_id'=>$student->id];
            if($operation==='exam-attempts')$query['course_id']=$first->course_id;
            $records=$this->get('/admin/'.$operation.'?'.http_build_query($query))->assertOk()->viewData('records');
            $next=$records->nextPageUrl();$this->assertNotNull($next);
            parse_str(parse_url($next,PHP_URL_QUERY),$nextQuery);
            foreach($query as $name=>$value)$this->assertSame((string)$value,$nextQuery[$name]??null);
            $this->assertSame('2',$nextQuery['page']);
            $this->get($next)->assertOk()->assertViewHas('records',fn($page)=>$page->currentPage()===2&&$page->count()>0);
        }
    }

    private function document(Enrollment $enrollment,string $type,string $status='current',bool $hasSnapshot=true): Document
    {
        $serial='DOC-'.strtoupper($type).'-'.$enrollment->id;
        $snapshot=$hasSnapshot?[
            'company_name'=>'National Council of Skill Academy','student_name'=>$enrollment->user->name,
            'course_name'=>$enrollment->course_snapshot['name'],'registration_number'=>$enrollment->registration_number,
            'course_code'=>$enrollment->course_snapshot['code'],'duration'=>'6 months','father_name'=>'',
            'address'=>'','signatory'=>'Authorized Signatory','summary'=>app(AcademicService::class)->summary($enrollment),
        ]:[];
        return Document::create(['enrollment_id'=>$enrollment->id,'type'=>$type,'serial'=>$serial,'status'=>$status,'revision'=>1,'snapshot'=>$snapshot,'issued_at'=>now()]);
    }

    public function test_result_detail_offers_only_current_renderable_documents_to_authorized_staff(): void
    {
        $f=$this->filterFixture();
        $marksheet=$this->document($f['a'],'marksheet');$certificate=$this->document($f['a'],'certificate');
        $this->document($f['b'],'marksheet','revoked');$superseded=$this->document($f['b'],'certificate','superseded');
        $legacy=$this->document($f['c'],'marksheet','current',false);
        $legacy->update(['path'=>'documents/legacy.pdf']);
        Storage::disk('local')->put($legacy->path,'Legacy file');
        $this->actingAs($this->staff(['results.manage','documents.manage']));
        $this->get('/admin/results/'.$f['a']->id)->assertOk()->assertSee(url('admin/documents/'.$marksheet->id.'/download'),false)->assertSee(url('admin/documents/'.$certificate->id.'/download'),false);
        foreach([$f['b'],$f['c'],$f['d']] as $enrollment)$this->get('/admin/results/'.$enrollment->id)->assertOk()->assertDontSee('/download',false);
        $this->get('/admin/documents/'.$marksheet->id.'/download')->assertOk()->assertDownload($marksheet->serial.'.pdf');
        $this->get('/admin/documents/'.$certificate->id.'/download/provisional')->assertOk()->assertDownload($certificate->serial.'-provisional.pdf');
        $this->get('/admin/documents/'.$superseded->id.'/download')->assertOk()->assertDownload($superseded->serial.'.pdf');
        $this->get('/admin/documents/'.$legacy->id)->assertOk()->assertSee('This document has no complete issued record to generate a PDF.')->assertDontSee('/download',false);
        $this->get('/admin/documents/'.$legacy->id.'/download')->assertNotFound();
        $this->assertSame([$legacy->path],Storage::disk('local')->allFiles('documents'));
        $this->actingAs($this->staff(['results.manage']))->get('/admin/results/'.$f['a']->id)->assertOk()->assertDontSee('/download',false);
        $this->get('/admin/documents/'.$marksheet->id.'/download')->assertForbidden();
    }
}

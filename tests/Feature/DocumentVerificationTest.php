<?php

namespace Tests\Feature;

use App\Models\{User,Category,Course,Subject,Enrollment,Document,ExamAttempt};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan,DB,Hash,Route};
use Tests\TestCase;

class DocumentVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        app('cache')->store('array')->flush();
        Settings::clear();
    }

    private function verificationInput(): array
    {
        return ['registration_number'=>'NCSA-NOT-FOUND','dob'=>'2000-01-02'];
    }

    public function test_repeated_page_visits_do_not_consume_verification_attempts(): void
    {
        for($visit=0;$visit<15;$visit++) $this->get('/verify/certificate')->assertOk();
        for($attempt=0;$attempt<10;$attempt++) $this->post('/verify/certificate',$this->verificationInput())->assertOk()->assertSee('Unable to Verify');
    }

    public function test_submission_limit_has_helpful_response_preserves_fields_and_does_not_block_get(): void
    {
        for($attempt=0;$attempt<10;$attempt++) $this->post('/verify/certificate',$this->verificationInput())->assertOk();

        $response=$this->post('/verify/certificate',$this->verificationInput());
        $response->assertStatus(429)->assertHeader('Retry-After')->assertSee('Too many verification attempts')->assertSee('value="NCSA-NOT-FOUND"',false)->assertSee('value="2000-01-02"',false);
        $this->assertGreaterThan(0,(int)$response->headers->get('Retry-After'));
        $this->assertLessThanOrEqual(60,(int)$response->headers->get('Retry-After'));
        $this->get('/verify/certificate')->assertOk();
        $this->get('/verify/marksheet')->assertOk();
    }

    public function test_unrelated_numeric_throttle_does_not_consume_document_verification_attempts(): void
    {
        Route::post('/test-unrelated-throttle',fn()=>response('Unrelated form'))->middleware('throttle:1,1');
        $this->post('/test-unrelated-throttle')->assertOk();
        $this->post('/test-unrelated-throttle')->assertStatus(429);

        $this->get('/verify/certificate')->assertOk();
        $this->post('/verify/certificate',$this->verificationInput())->assertOk()->assertSee('Unable to Verify');
    }

    public function test_admission_verification_shows_only_the_matching_students_eligible_courses(): void
    {
        $this->get('/verify')->assertOk()->assertSee('Verify Admission')->assertSee(url('verify/admission'));
        $this->get('/verify/admission')->assertOk()->assertSee('Admission Verification');

        [$student, $completed, , $input] = $this->documentWithIssuedMarks();
        $categoryId = $completed->course->category_id;
        foreach (['enrolled' => 'Enrolled course', 'suspended' => 'Blocked course', 'pending' => 'Pending course'] as $status => $name) {
            $course = Course::create(['category_id' => $categoryId, 'name' => $name, 'slug' => $status, 'code' => $status]);
            Enrollment::create([
                'user_id' => $student->id, 'course_id' => $course->id, 'registration_number' => 'NCSA-'.$status,
                'status' => $status, 'amount' => 100, 'currency' => 'INR', 'country' => 'IN', 'course_snapshot' => [],
            ]);
        }
        $otherStudent = User::create([
            'name' => 'Other Student', 'email' => 'other-admission@example.test', 'password' => Hash::make('Private1234'),
            'is_student' => true, 'profile' => ['dob' => $input['dob']],
        ]);
        Enrollment::create([
            'user_id' => $otherStudent->id, 'course_id' => $completed->course_id, 'registration_number' => 'NCSA-OTHER',
            'status' => 'enrolled', 'amount' => 100, 'currency' => 'INR', 'country' => 'IN', 'course_snapshot' => ['name' => 'Other student course'],
        ]);

        $this->post('/verify/admission', $input)->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Admissions Found')->assertSee($student->name)
            ->assertSee('<dt>Enrolled course</dt><dd>Enrolled</dd>', false)
            ->assertSee('<dt>Blocked course</dt><dd>Blocked</dd>', false)
            ->assertSee('<dt>Current Enrollment Course</dt><dd>Completed</dd>', false)
            ->assertDontSee('Pending course')->assertDontSee('Other student course')->assertDontSee($student->email);

        $this->post('/verify/admission', array_merge($input, ['dob' => '2000-01-03']))
            ->assertOk()->assertSee('Unable to Verify')->assertDontSee($student->name)->assertDontSee('Enrolled course');
    }

    public function test_admission_verification_hides_pending_only_enrollments(): void
    {
        [$student, $enrollment, , $input] = $this->documentWithIssuedMarks();
        $enrollment->update(['status' => 'pending']);

        $this->post('/verify/admission', $input)->assertOk()->assertSee('Unable to Verify')
            ->assertDontSee($student->name)->assertDontSee('Current Enrollment Course');
    }

    /** @dataProvider documentTypes */
    public function test_only_current_documents_with_matching_birth_date_are_verified_without_private_data(string $type): void
    {
        $student=User::create(['name'=>'Verification Student','email'=>'private-student@example.test','password'=>Hash::make('Private1234'),'is_student'=>true,'profile'=>['dob'=>'2000-01-02','father_name'=>'Private Parent','address'=>'Private address']]);
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);
        $course=Course::create(['category_id'=>$category->id,'name'=>'Basic Computing','slug'=>'basic-computing','code'=>'NCSA-VERIFY']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'NCSA-VERIFY-001','status'=>'completed','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>['name'=>'Basic Computing','subjects'=>[]]]);
        $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>$type,'serial'=>'NCSA-DOC-VERIFY-001','revision'=>1,'status'=>'current','path'=>'documents/private/document-verification-test.pdf','snapshot'=>[],'issued_at'=>now()]);
        $input=['registration_number'=>$enrollment->registration_number,'dob'=>'2000-01-02'];

        $this->post('/verify/'.$type,$input)->assertOk()->assertSee('Document Verified')->assertSee('Verification Student')->assertSee('Basic Computing')->assertSee($document->serial)->assertDontSee($student->email)->assertDontSee($document->path)->assertDontSee('Private Parent')->assertDontSee('Private address');
        $this->post('/verify/'.$type,array_merge($input,['dob'=>'2000-01-03']))->assertOk()->assertSee('Unable to Verify')->assertDontSee($document->serial)->assertDontSee('Verification Student');
        $document->update(['status'=>'revoked']);
        $this->post('/verify/'.$type,$input)->assertOk()->assertSee('Unable to Verify')->assertDontSee($document->serial)->assertDontSee('Verification Student');
    }

    public static function documentTypes(): array
    {
        return [['certificate'],['marksheet']];
    }

    private function documentWithIssuedMarks(string $type='marksheet',bool $passed=true): array
    {
        $student=User::create(['name'=>'Current Student Name','email'=>'private-marks@example.test','password'=>Hash::make('Private1234'),'is_student'=>true,'profile'=>['dob'=>'2000-01-02']]);
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);
        $course=Course::create(['category_id'=>$category->id,'name'=>'Current Live Course','slug'=>'live-course','code'=>'NCSA-LIVE']);
        $liveSubject=Subject::create(['course_id'=>$course->id,'title'=>'Current live subject','slug'=>'live-subject']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'NCSA-CURRENT-REG','status'=>'completed','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>['name'=>'Current Enrollment Course','pass_percentage'=>40,'subjects'=>[['id'=>$liveSubject->id,'title'=>$liveSubject->title,'questions'=>[['marks'=>100]]]]]]);
        ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$liveSubject->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>1,'total_marks'=>100,'submitted_at'=>now()]);
        $summary=[
            'complete'=>true,'passed'=>$passed,'obtained'=>$passed?80:54,'total'=>100,'percentage'=>$passed?80:54,'pass_percentage'=>50,
            'subjects'=>[
                ['id'=>'PRIVATE-QUESTION-ID','title'=>'Issued Office Foundations','submitted'=>true,'obtained'=>42,'total'=>60,'percentage'=>70,'passed'=>true,'correct_option'=>'PRIVATE-CORRECT-ANSWER','options'=>['PRIVATE-OPTION-TEXT']],
                ['title'=>'Issued Document Practice','submitted'=>true,'obtained'=>$passed?38:12,'total'=>40,'percentage'=>$passed?95:30,'passed'=>$passed],
            ],
            'question_snapshot'=>[['text'=>'PRIVATE-EXAM-QUESTION','correct_option'=>'PRIVATE-CORRECT-ANSWER']],
        ];
        $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>$type,'serial'=>'NCSA-ISSUED-MARKS','status'=>'current','revision'=>1,'snapshot'=>['student_name'=>'Issued Student Name','course_name'=>'Issued Course Name','registration_number'=>'NCSA-ISSUED-REG','summary'=>$summary],'issued_at'=>now()]);
        return [$student,$enrollment,$document,['registration_number'=>$enrollment->registration_number,'dob'=>'2000-01-02']];
    }

    /** @dataProvider issuedResults */
    public function test_marksheet_verification_shows_issued_marks_and_result_without_live_data_or_answer_keys(bool $passed): void
    {
        [$student,$enrollment,$document,$input]=$this->documentWithIssuedMarks('marksheet',$passed);
        $response=$this->post('/verify/marksheet',$input);
        $response->assertOk()->assertSee('Document Verified')->assertSee('Issued Student Name')->assertSee('Issued Course Name')->assertSee('NCSA-ISSUED-REG')->assertSee('Subject')->assertSee('Maximum marks')->assertSee('Marks obtained')->assertSee('Percentage')->assertSee('Result')->assertSee('Issued Office Foundations')->assertSee('Issued Document Practice')->assertSee('42.00')->assertSee('60.00')->assertSee('70.00%')->assertSee($passed?'80.00%':'54.00%')->assertSee($passed?'PASS':'FAIL');
        $this->assertMatchesRegularExpression('/Overall result:\s*<strong\b[^>]*>\s*'.($passed?'PASS':'FAIL').'\s*<\/strong>/u',$response->getContent());
        foreach(['Current Student Name','Current Live Course','Current Enrollment Course','Current live subject','PRIVATE-QUESTION-ID','PRIVATE-CORRECT-ANSWER','PRIVATE-OPTION-TEXT','PRIVATE-EXAM-QUESTION',$student->email] as $privateValue)$response->assertDontSee($privateValue);
    }

    public static function issuedResults(): array
    {
        return ['passed marksheet'=>[true],'failed subject despite aggregate above threshold'=>[false]];
    }

    public function test_certificate_verification_never_displays_marks_even_when_snapshot_contains_a_summary(): void
    {
        [$student,$enrollment,$document,$input]=$this->documentWithIssuedMarks('certificate');
        $this->post('/verify/certificate',$input)->assertOk()->assertSee('Document Verified')->assertSee('Issued Student Name')->assertSee('Issued Course Name')->assertDontSee('Maximum marks')->assertDontSee('Marks obtained')->assertDontSee('Issued Office Foundations')->assertDontSee('PRIVATE-CORRECT-ANSWER');
    }

    public function test_mismatched_birth_date_and_revoked_marksheet_do_not_expose_marks(): void
    {
        [$student,$enrollment,$document,$input]=$this->documentWithIssuedMarks();
        $this->post('/verify/marksheet',array_merge($input,['dob'=>'2000-01-03']))->assertOk()->assertSee('Unable to Verify')->assertDontSee('Issued Office Foundations')->assertDontSee('Marks obtained')->assertDontSee('Issued Student Name');
        $document->update(['status'=>'revoked']);
        $this->post('/verify/marksheet',$input)->assertOk()->assertSee('Unable to Verify')->assertDontSee('Issued Office Foundations')->assertDontSee('Marks obtained')->assertDontSee('Issued Student Name');
    }

    public function test_legacy_marksheet_without_saved_summary_is_verified_without_inventing_live_marks(): void
    {
        [$student,$enrollment,$document,$input]=$this->documentWithIssuedMarks();
        $snapshot=$document->snapshot;unset($snapshot['summary']);$document->update(['snapshot'=>$snapshot]);
        $this->post('/verify/marksheet',$input)->assertOk()->assertSee('Document Verified')->assertSee('Marks are unavailable for this document.')->assertDontSee('Marks obtained')->assertDontSee('Current live subject')->assertDontSee('Issued Office Foundations');
    }
}

<?php

namespace Tests\Feature;

use App\Models\{User,Category,Course,Subject,Question,Enrollment,ExamAttempt,Document,MarkAdjustment,Payment};
use App\Services\{AcademicService,DocumentService};
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash,Storage};
use Tests\TestCase;

class AcademicFlowTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();
        $app['config']->set('database.default','sqlite');
        $app['config']->set('database.connections.sqlite.database',':memory:');
        $app['config']->set('app.url','http://localhost');
        $app['config']->set('session.path','/'); $app['url']->forceRootUrl('http://localhost');
        $app['config']->set('session.driver','array');
        $app['config']->set('cache.default','array');
        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function fixture(int $paidAmount = 100): array
    {
        $user=User::create(['name'=>'Academic Test Student','email'=>'academic@example.test','mobile'=>'+919876543210','password'=>Hash::make('Private1234'),'is_student'=>true,'is_active'=>true,'must_change_password'=>false,'profile'=>['dob'=>'1999-01-02','country'=>'IN','father_name'=>'Test Parent']]);
        $category=Category::create(['name'=>'Computing','slug'=>'computing','is_published'=>true]);
        $course=Course::create(['category_id'=>$category->id,'name'=>'Assessment test course','slug'=>'assessment-test','code'=>'NCSA-TEST','price_inr'=>100,'price_usd'=>10,'is_published'=>true,'enrollment_enabled'=>true,'pass_percentage'=>40,'revision'=>1]);
        foreach(['Foundations','Safety'] as $index=>$title) {
            $path='subjects/test-'.$index.'.pdf';Storage::disk('local')->put($path,'%PDF-1.4 test fixture');
            $subject=Subject::create(['course_id'=>$course->id,'title'=>$title,'slug'=>strtolower($title),'pdf_path'=>$path,'content'=>'<p>Original test learning content.</p>','sort_order'=>$index,'is_published'=>true]);
            Question::create(['subject_id'=>$subject->id,'text'=>'Choose the correct option.','options'=>['Correct','Wrong','Wrong','Wrong'],'correct_option'=>0,'marks'=>10,'sort_order'=>1]);
        }
        $snapshot=app(AcademicService::class)->captureSnapshot($course);
        $enrollment=Enrollment::create(['user_id'=>$user->id,'course_id'=>$course->id,'registration_number'=>'NCSA-TEST-0001','status'=>'enrolled','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>$snapshot]);
        $this->recordPayment($enrollment, $paidAmount);
        return [$user,$course,$enrollment,$course->subjects()->orderBy('sort_order')->get()];
    }

    private function recordPayment(Enrollment $enrollment, int $amount): Payment
    {
        return $enrollment->payments()->create([
            'user_id' => $enrollment->user_id, 'amount' => $amount, 'currency' => 'INR',
            'status' => 'captured', 'mode' => 'manual', 'is_manual' => true,
        ]);
    }

    public function test_partial_payment_unlocks_learning_but_only_full_payment_unlocks_exams(): void
    {
        [$student, , $enrollment, $subjects] = $this->fixture(50);
        $this->actingAs($student);
        $subject = $subjects->first();
        $courseUrl = '/student/courses/'.$enrollment->id;
        $examUrl = $courseUrl.'/exams/'.$subject->id;
        $resultUrl = '/student/results/'.$enrollment->id;

        $this->get($courseUrl.'/subjects/'.$subject->id)->assertOk();
        $this->get($courseUrl.'/subjects/'.$subject->id.'/pdf')->assertOk();
        $this->get('/student/exams')->assertOk()->assertSee('Pay remaining balance');
        $this->get($examUrl)->assertForbidden();
        $this->postJson($examUrl.'/start')->assertForbidden();
        $this->get($resultUrl.'/marksheet')->assertForbidden();

        $finalPayment = $this->recordPayment($enrollment, 50);
        $token = $this->start($enrollment, $subject);
        $finalPayment->update(['status' => 'refunded']);
        $this->submit($enrollment, $subject, $token)->assertForbidden();
        $this->assertDatabaseHas('exam_attempts', ['status' => 'in_progress']);
        $this->assertDatabaseCount('documents', 0);
    }

    private function start(Enrollment $enrollment,Subject $subject): string
    {
        return $this->postJson('/student/courses/'.$enrollment->id.'/exams/'.$subject->id.'/start')->assertOk()->json('run_token');
    }

    private function submit(Enrollment $enrollment,Subject $subject,string $token,int $answer=0)
    {
        return $this->postJson('/student/courses/'.$enrollment->id.'/exams/'.$subject->id.'/submit',['run_token'=>$token,'answers'=>[$subject->questions->first()->id=>$answer]]);
    }

    public function test_student_can_sign_in_and_take_an_exam_with_their_original_password(): void
    {
        [$student, , $enrollment, $subjects] = $this->fixture();
        $student->update(['must_change_password' => true]);

        $this->post('/login', ['login' => $student->email, 'password' => 'Private1234'])
            ->assertRedirect('/student/dashboard');
        $subject = $subjects->first();
        $this->get('/student/courses/'.$enrollment->id.'/exams/'.$subject->id)->assertOk();
        $this->submit($enrollment, $subject, $this->start($enrollment, $subject))->assertOk();
    }

    public function test_reopening_restarts_run_invalidates_stale_tab_and_never_exposes_answer_key(): void
    {
        [$user,$course,$enrollment,$subjects]=$this->fixture();$subject=$subjects->first();$this->actingAs($user);
        $first=$this->postJson('/student/courses/'.$enrollment->id.'/exams/'.$subject->id.'/start')->assertOk();
        $this->assertArrayNotHasKey('correct_option',$first->json('questions.0'));
        $second=$this->start($enrollment,$subject);$this->assertNotSame($first->json('run_token'),$second);
        $this->submit($enrollment,$subject,$first->json('run_token'))->assertStatus(409);
        $this->submit($enrollment,$subject,$second)->assertOk();
        $this->submit($enrollment,$subject,$second)->assertOk();
        $this->assertDatabaseCount('exam_attempts',1);
        $this->assertSame('submitted',ExamAttempt::first()->status);
        $this->assertEquals(10,ExamAttempt::first()->obtained_marks);
        $this->postJson('/student/courses/'.$enrollment->id.'/exams/'.$subject->id.'/start')->assertStatus(409);
        $this->get('/student/results/'.$enrollment->id)->assertForbidden();
        $this->assertDatabaseCount('documents',0);
    }

    public function test_all_subject_submissions_unlock_marksheet_but_failure_locks_certificate(): void
    {
        [$user,$course,$enrollment,$subjects]=$this->fixture();$this->actingAs($user);
        foreach($subjects as $index=>$subject)$this->submit($enrollment,$subject,$this->start($enrollment,$subject),$index===0?0:1)->assertOk();
        $summary=app(AcademicService::class)->summary($enrollment->fresh());
        $this->assertTrue($summary['complete']);$this->assertFalse($summary['passed']);
        $this->assertDatabaseHas('documents',['enrollment_id'=>$enrollment->id,'type'=>'marksheet','status'=>'current']);
        $this->assertDatabaseMissing('documents',['enrollment_id'=>$enrollment->id,'type'=>'certificate','status'=>'current']);
        $this->get('/student/results/'.$enrollment->id)->assertOk()->assertSee('NOT PASSED');
        $this->get('/student/results/'.$enrollment->id.'/marksheet')->assertOk()->assertHeader('content-type','application/pdf');
        $this->get('/student/results/'.$enrollment->id.'/certificate')->assertForbidden();
    }

    public function test_passed_documents_are_private_and_mark_corrections_version_and_revoke_them(): void
    {
        [$user,$course,$enrollment,$subjects]=$this->fixture();$this->actingAs($user);
        foreach($subjects as $subject)$this->submit($enrollment,$subject,$this->start($enrollment,$subject))->assertOk();
        $certificate=Document::where('type','certificate')->where('status','current')->firstOrFail();
        $this->assertNull($certificate->path);
        $this->get('/student/results/'.$enrollment->id)->assertOk()
            ->assertSee('Download provisional certificate')->assertSee('Request original hardcopy');
        $this->get('/student/results/'.$enrollment->id.'/certificate')->assertOk()
            ->assertDownload($certificate->serial.'-provisional.pdf');
        $this->assertSame([], Storage::disk('local')->allFiles('documents'));
        $other=User::create(['name'=>'Other Student','email'=>'other@example.test','mobile'=>'+919876543211','password'=>Hash::make('Private1234'),'is_student'=>true,'is_active'=>true]);
        $this->actingAs($other)->get('/student/results/'.$enrollment->id.'/certificate')->assertForbidden();
        $this->actingAs($other)->get('/student/courses/'.$enrollment->id.'/subjects/'.$subjects->first()->id.'/pdf')->assertForbidden();
        $this->actingAs($user);
        $this->post('/verify/certificate',['registration_number'=>$enrollment->registration_number,'dob'=>'1999-01-02'])->assertOk()->assertSee('Academic Test Student')->assertDontSee('academic@example.test');
        $attempt=$enrollment->attempts()->where('subject_id',$subjects->first()->id)->firstOrFail();
        $attempt->update(['obtained_marks'=>4]);
        $this->assertTrue(app(AcademicService::class)->summary($enrollment)['passed']);
        MarkAdjustment::create(['exam_attempt_id'=>$attempt->id,'user_id'=>$user->id,'previous_marks'=>10,'new_marks'=>0,'reason'=>'Document revision test']);
        $attempt->update(['obtained_marks'=>0]);app(DocumentService::class)->regenerate($enrollment);
        $this->assertSame('revoked',$certificate->fresh()->status);
        $this->assertDatabaseHas('documents',['type'=>'marksheet','revision'=>1,'status'=>'superseded']);
        $this->assertDatabaseHas('documents',['type'=>'marksheet','revision'=>2,'status'=>'current']);
        $this->get('/student/results/'.$enrollment->id.'/certificate')->assertForbidden();
        $this->post('/verify/certificate',['registration_number'=>$enrollment->registration_number,'dob'=>'1999-01-02'])->assertOk()->assertDontSee($certificate->serial);
    }

    public function test_payment_and_ownership_guards_and_question_snapshot_are_enforced(): void
    {
        [$user,$course,$enrollment,$subjects]=$this->fixture();$this->actingAs($user);$subject=$subjects->first();
        $enrollment->update(['status'=>'pending']);
        $this->postJson('/student/courses/'.$enrollment->id.'/exams/'.$subject->id.'/start')->assertForbidden();
        $enrollment->update(['status'=>'enrolled']);
        $subject->questions()->update(['correct_option'=>1]);
        $token=$this->start($enrollment,$subject);
        $this->postJson('/student/courses/'.$enrollment->id.'/exams/'.$subject->id.'/submit',['run_token'=>$token,'answers'=>['999999'=>0]])->assertUnprocessable();
        $this->submit($enrollment,$subject,$token,0)->assertOk();
        $this->assertEquals(10,ExamAttempt::first()->obtained_marks);
    }
}

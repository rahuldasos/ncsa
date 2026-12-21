<?php

namespace Tests\Feature;

use App\Models\{User,Role,Category,Course,Subject,Question,Enrollment,Payment,ExamAttempt,Document,MarkAdjustment};
use App\Services\{AcademicService,PaymentService,Settings};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Http};
use Tests\TestCase;

class EnrollmentManagementTest extends TestCase
{
    private User $admin;
    private User $student;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');DB::purge('sqlite');Artisan::call('migrate',['--force'=>true]);Settings::clear();
        $this->admin=$this->staff(['enrollments.manage','students.manage','payments.view','payments.add','payments.edit']);
        $this->student=User::create(['name'=>'Student Name','email'=>'student@example.test','password'=>Hash::make('Secret99'),'is_student'=>true,'is_active'=>true,'must_change_password'=>false]);
        $this->course=$this->readyCourse('Computing');$this->actingAs($this->admin);
    }

    private function staff(array $permissions): User
    {
        $role=Role::create(['name'=>'Registrar','slug'=>'registrar-'.uniqid(),'permissions'=>$permissions]);
        $user=User::create(['name'=>'Registrar','email'=>uniqid().'@example.test','password'=>Hash::make('Secret99'),'is_student'=>false,'is_active'=>true,'must_change_password'=>false]);$user->roles()->attach($role);return $user;
    }

    private function readyCourse(string $name): Course
    {
        $category=Category::firstOrCreate(['slug'=>'skills'],['name'=>'Skills','is_published'=>true]);
        $course=Course::create(['category_id'=>$category->id,'name'=>$name,'slug'=>strtolower($name),'code'=>'NCSA-'.strtoupper($name),'price_inr'=>1000,'price_usd'=>20,'pass_percentage'=>40,'is_published'=>true,'enrollment_enabled'=>true]);
        $subject=Subject::create(['course_id'=>$course->id,'title'=>$name.' Basics','slug'=>'basics','pdf_path'=>'subjects/example.pdf','is_published'=>true]);
        Question::create(['subject_id'=>$subject->id,'text'=>'Select A','options'=>['A','B','C','D'],'correct_option'=>0,'marks'=>10]);return $course;
    }

    private function enrollment(): Enrollment
    {
        return Enrollment::create(['user_id'=>$this->student->id,'course_id'=>$this->course->id,'registration_number'=>'NCSA-TEST-ENROLL','status'=>'pending','currency'=>'INR','amount'=>1000,'country'=>'IN','course_snapshot'=>app(AcademicService::class)->captureSnapshot($this->course)]);
    }

    private function fields(?Enrollment $enrollment=null): array
    {
        return ['user_id'=>$this->student->id,'course_id'=>$this->course->id,'registration_number'=>$enrollment?->registration_number,'status'=>'pending','currency'=>'INR','amount'=>1000,'country'=>'IN','started_at'=>null,'completed_at'=>null,'notes'=>'Office record','change_reason'=>'Corrected by registrar'];
    }

    private function payment(array $replace=[]): array
    {
        return array_replace(['status'=>'captured','method'=>'cash','amount'=>1000,'currency'=>'INR','paid_at'=>'2026-11-02T12:00','payer_name'=>'Student Parent','reference'=>'CASH-1001','notes'=>'Received at office'],$replace);
    }

    public function test_manual_payment_uses_remaining_balance_and_hides_payment_options_when_paid(): void
    {
        $enrollment = $this->enrollment();
        $payment = Payment::create([
            'enrollment_id' => $enrollment->id,
            'user_id' => $this->student->id,
            'amount' => 501,
            'currency' => 'INR',
            'status' => 'captured',
            'method' => 'cash',
            'mode' => 'manual',
        ]);
        Settings::set('phone', '+91 98765 43210');
        Settings::set('razorpay_key_id', 'test-key');
        Settings::set('razorpay_key_secret', 'test-secret', true);
        $url = '/student/payments/'.$enrollment->id;

        $this->actingAs($this->student)->get($url)->assertOk()
            ->assertSee('Manual payment')
            ->assertSee('data:image/png;base64,', false)
            ->assertSee('UPI QR code for INR 499.00')
            ->assertSee('dasbond@icici')
            ->assertSee('9999999999')
            ->assertSee('NCS0000A00')
            ->assertSee('href="tel:+919876543210"', false)
            ->assertSee('id="pay-button"', false);

        $enrollment->update(['currency' => 'USD']);
        $this->get($url)->assertOk()->assertSee('Bank transfer details')
            ->assertDontSee('data:image/png;base64,', false);

        $enrollment->update(['currency' => 'INR']);
        $payment->update(['amount' => 1000]);
        $this->get($url)->assertOk()->assertDontSee('Manual payment')
            ->assertDontSee('id="pay-button"', false);
    }

    public function test_admin_can_create_pending_enrollment_without_payment_and_with_unready_course(): void
    {
        $data=$this->fields();$data['new_payment']=['status'=>null,'method'=>null,'amount'=>null,'currency'=>'INR'];
        $this->post('/admin/enrollments',$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(0,Payment::count());
        $this->assertMatchesRegularExpression('/\AN[0-9]{10}\z/', Enrollment::firstOrFail()->registration_number);
        $draft=Course::create(['category_id'=>$this->course->category_id,'name'=>'Draft Course','slug'=>'draft','code'=>'DRAFT','pass_percentage'=>40]);$data['course_id']=$draft->id;
        $this->post('/admin/enrollments',$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([],Enrollment::where('course_id',$draft->id)->first()->course_snapshot['subjects']);
    }

    public function test_student_enrollment_generates_a_registration_number(): void
    {
        $this->actingAs($this->student)->post('/student/apply-new-course', ['course_id' => $this->course->id])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertMatchesRegularExpression('/\AN[0-9]{10}\z/', $this->student->enrollments()->firstOrFail()->registration_number);
    }

    public function test_admin_can_record_cash_and_upi_and_change_payment_status_with_audit(): void
    {
        $enrollment=$this->enrollment();$data=$this->fields($enrollment);$data['status']='enrolled';$data['new_payment']=$this->payment();
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasNoErrors()->assertRedirect();
        $payment=Payment::firstOrFail();$this->assertTrue($payment->is_manual);$this->assertSame('cash',$payment->method);$this->assertSame(0.0,$enrollment->fresh()->balanceDue());$this->assertSame('enrolled',$enrollment->fresh()->status);
        unset($data['new_payment']);$data['status']='pending';$data['payments']=[$payment->id=>$this->payment(['status'=>'refunded','method'=>'upi','reference'=>'UPI-REFUND-42'])];
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1000.0,$enrollment->fresh()->balanceDue());$this->assertSame('UPI-REFUND-42',$payment->fresh()->reference);$this->assertDatabaseHas('audit_logs',['action'=>'payment.admin_updated']);$this->assertSame(2,DB::table('enrollment_revisions')->count());
    }

    public function test_validation_prevents_unpaid_activation_and_missing_non_cash_reference(): void
    {
        $enrollment=$this->enrollment();$data=$this->fields($enrollment);$data['status']='enrolled';
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasErrors('status');
        $data['new_payment']=$this->payment(['method'=>'upi','reference'=>null]);
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasErrors('payments');
        $this->assertSame(0,Payment::count());$this->assertSame(0,DB::table('enrollment_revisions')->count());$this->assertSame('pending',$enrollment->fresh()->status);
    }

    public function test_course_change_archives_attempts_and_revokes_documents_after_confirmation(): void
    {
        $enrollment=$this->enrollment();$subject=$this->course->subjects()->first();
        $attempt=ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>9,'total_marks'=>10]);
        MarkAdjustment::create(['exam_attempt_id'=>$attempt->id,'user_id'=>$this->admin->id,'previous_marks'=>8,'new_marks'=>9,'reason'=>'Corrected after review']);
        Document::create(['enrollment_id'=>$enrollment->id,'type'=>'marksheet','serial'=>'MS-TEST','revision'=>1,'status'=>'current','snapshot'=>[]]);
        $next=$this->readyCourse('Accounting');$data=$this->fields($enrollment);$data['course_id']=$next->id;
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasErrors('reset_learning');
        $data['reset_learning']=1;$this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($next->id,(int)$enrollment->fresh()->course_id);$this->assertSame('Accounting',$enrollment->fresh()->course_snapshot['name']);$this->assertSame(0,ExamAttempt::count());$this->assertSame('revoked',Document::first()->status);
        $history=json_decode(DB::table('enrollment_revisions')->first()->previous_details,true);$this->assertSame('9.00',$history['attempts'][0]['obtained_marks']);$this->assertSame('Corrected after review',$history['attempts'][0]['adjustments'][0]['reason']);$this->assertSame('Computing',$history['enrollment']['course_snapshot']['name']);
    }

    public function test_block_and_suspend_actions_are_separate_and_reversible(): void
    {
        $enrollment=$this->enrollment();$this->patch('/admin/enrollments/'.$enrollment->id.'/status',['action'=>'block'])->assertRedirect();$this->assertSame('suspended',$enrollment->fresh()->status);$this->assertTrue($this->student->fresh()->is_active);
        $this->patch('/admin/enrollments/'.$enrollment->id.'/status',['action'=>'unblock'])->assertRedirect();$this->assertSame('pending',$enrollment->fresh()->status);
        $this->patch('/admin/students/'.$this->student->id.'/status',['action'=>'suspend'])->assertRedirect();$this->assertFalse($this->student->fresh()->is_active);$this->assertSame('pending',$enrollment->fresh()->status);
        $this->actingAs($this->student->fresh())->get('/student/dashboard')->assertForbidden();
        $this->actingAs($this->admin)->patch('/admin/students/'.$this->student->id.'/status',['action'=>'activate'])->assertRedirect();$this->assertTrue($this->student->fresh()->is_active);
    }

    public function test_payment_tampering_and_duplicates_are_rejected_atomically(): void
    {
        $enrollment=$this->enrollment();$otherCourse=$this->readyCourse('Design');$other=Enrollment::create(array_merge(collect($this->fields())->except('change_reason')->all(),['course_id'=>$otherCourse->id,'registration_number'=>'OTHER','course_snapshot'=>[]]));
        $payment=Payment::create(['enrollment_id'=>$other->id,'user_id'=>$this->student->id,'amount'=>100,'currency'=>'INR','status'=>'created']);$data=$this->fields($enrollment);$data['payments']=[$payment->id=>$this->payment()];
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasErrors('payments');$this->assertSame('created',$payment->fresh()->status);
        unset($data['payments']);$data['course_id']=$otherCourse->id;$this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasErrors('course_id');
        $this->actingAs($this->staff(['enrollments.manage']));$data=$this->fields($enrollment);$data['new_payment']=$this->payment();$this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertForbidden();
    }

    public function test_online_checkout_charges_only_balance_and_never_unblocks_enrollment(): void
    {
        $enrollment=$this->enrollment();Payment::create(['enrollment_id'=>$enrollment->id,'user_id'=>$this->student->id,'amount'=>400,'currency'=>'INR','status'=>'captured','method'=>'cash','mode'=>'manual']);
        Settings::set('razorpay_key_id','test-key');Settings::set('razorpay_key_secret','test-secret',true);Http::fake(['api.razorpay.com/v1/orders'=>Http::response(['id'=>'order_partial'],200)]);
        $payment=app(PaymentService::class)->order($enrollment);$this->assertSame('600.00',$payment->amount);Http::assertSent(fn($request)=>$request['amount']===60000);
        $enrollment->update(['status'=>'suspended','blocked_from_status'=>'pending']);
        app(PaymentService::class)->capture($payment,['id'=>'pay_partial','order_id'=>'order_partial','amount'=>60000,'currency'=>'INR','status'=>'captured','method'=>'upi']);
        $this->assertSame('suspended',$enrollment->fresh()->status);$this->assertSame(0.0,$enrollment->fresh()->balanceDue());$this->assertTrue($payment->fresh()->metadata['needs_reconciliation']);
    }

    public function test_razorpay_installments_respect_the_first_minimum_and_pay_the_balance(): void
    {
        $enrollment = $this->enrollment();
        Settings::set('razorpay_key_id', 'test-key');
        Settings::set('razorpay_key_secret', 'test-secret', true);
        Settings::set('razorpay_minimum_first_payment_percent', 60);
        Http::fake(['api.razorpay.com/v1/orders' => Http::sequence()->push(['id' => 'order_first'])->push(['id' => 'order_remaining'])]);
        $this->actingAs($this->student);
        $orderUrl = '/student/payments/'.$enrollment->id.'/order';

        $this->postJson($orderUrl, ['amount' => '599.99'])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson($orderUrl, ['amount' => '1000.01'])->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson($orderUrl, ['amount' => '600.00'])->assertOk()->assertJson(['order_id' => 'order_first', 'amount' => 60000]);
        $this->postJson($orderUrl, ['amount' => '600.00'])->assertOk()->assertJson(['order_id' => 'order_first']);
        Http::assertSentCount(1);

        $service = app(PaymentService::class);
        $first = Payment::where('order_id', 'order_first')->firstOrFail();
        $entity = ['id' => 'pay_first', 'order_id' => 'order_first', 'amount' => 60000, 'currency' => 'INR', 'status' => 'captured'];
        $service->capture($first, $entity);
        $service->capture($first, $entity);
        $this->assertSame('enrolled', $enrollment->fresh()->status);
        $this->assertSame('partial', $enrollment->fresh()->paymentStatus());
        $this->assertSame(400.0, $enrollment->fresh()->balanceDue());
        $this->get('/student/payments/'.$enrollment->id)->assertOk()->assertSee('Partial payment')->assertSee('Open your course');

        $this->postJson($orderUrl)->assertOk()->assertJson(['order_id' => 'order_remaining', 'amount' => 40000]);
        $remaining = Payment::where('order_id', 'order_remaining')->firstOrFail();
        $service->capture($remaining, ['id' => 'pay_remaining', 'order_id' => 'order_remaining', 'amount' => 40000, 'currency' => 'INR', 'status' => 'captured']);
        $this->assertSame('paid', $enrollment->fresh()->paymentStatus());
        $this->assertTrue($enrollment->fresh()->canAccessExams());
    }

    public function test_manual_partial_payment_activates_a_pending_enrollment_and_refund_closes_access(): void
    {
        $enrollment = $this->enrollment();
        $url = '/admin/enrollments/'.$enrollment->id;
        $data = $this->fields($enrollment);
        $data['new_payment'] = $this->payment(['status' => 'partial', 'amount' => 200]);

        $this->get($url.'/edit')->assertOk()->assertSee('Partial payment');
        $this->patch($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $payment = $enrollment->payments()->firstOrFail();
        $this->assertTrue($payment->metadata['partial_payment']);
        $this->assertSame('enrolled', $enrollment->fresh()->status);
        $this->assertSame(800.0, $enrollment->fresh()->balanceDue());

        $this->patch($url.'/status', ['action' => 'block'])->assertRedirect();
        $this->patch($url.'/status', ['action' => 'unblock'])->assertRedirect();
        $this->assertSame('enrolled', $enrollment->fresh()->status);

        unset($data['new_payment']);
        $data['status'] = 'enrolled';
        $data['payments'] = [$payment->id => $this->payment(['status' => 'refunded', 'amount' => 200])];
        $this->patch($url, $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertFalse($enrollment->fresh()->canAccessLearning());
    }

    public function test_stale_checkout_does_not_activate_a_transferred_course(): void
    {
        $enrollment=$this->enrollment();$payment=Payment::create(['enrollment_id'=>$enrollment->id,'user_id'=>$this->student->id,'order_id'=>'order_old','amount'=>1000,'currency'=>'INR','status'=>'created','metadata'=>['course_id'=>$this->course->id,'enrollment_fee'=>1000]]);
        $next=$this->readyCourse('Newcourse');$enrollment->update(['course_id'=>$next->id]);
        app(PaymentService::class)->capture($payment,['id'=>'pay_old','order_id'=>'order_old','amount'=>100000,'currency'=>'INR','status'=>'captured']);
        $this->assertSame('pending',$enrollment->fresh()->status);$this->assertTrue($payment->fresh()->metadata['needs_reconciliation']);$this->assertSame(1000.0,$enrollment->fresh()->balanceDue());
    }

    public function test_duplicate_online_reference_is_not_counted_twice(): void
    {
        $enrollment=$this->enrollment();Payment::create(['enrollment_id'=>$enrollment->id,'user_id'=>$this->student->id,'amount'=>400,'currency'=>'INR','status'=>'captured','method'=>'upi','reference'=>'UPI-UNIQUE']);
        $data=$this->fields($enrollment);$data['new_payment']=$this->payment(['method'=>'upi','reference'=>'UPI-UNIQUE','amount'=>600]);
        $this->patch('/admin/enrollments/'.$enrollment->id,$data)->assertSessionHasErrors('payments');$this->assertSame(1,Payment::count());$this->assertSame(600.0,$enrollment->fresh()->balanceDue());
    }

    public function test_valid_final_capture_activates_once_and_admin_corrected_payment_stays_corrected(): void
    {
        $enrollment=$this->enrollment();$payment=Payment::create(['enrollment_id'=>$enrollment->id,'user_id'=>$this->student->id,'order_id'=>'order_valid','amount'=>1000,'currency'=>'INR','status'=>'created']);
        $entity=['id'=>'pay_valid','order_id'=>'order_valid','amount'=>100000,'currency'=>'INR','status'=>'captured'];
        app(PaymentService::class)->capture($payment,$entity);app(PaymentService::class)->capture($payment,$entity);
        $this->assertSame('enrolled',$enrollment->fresh()->status);$this->assertSame(1,Payment::count());
        $payment->refresh()->update(['status'=>'refunded','metadata'=>['admin_override'=>true]]);$enrollment->refresh()->update(['status'=>'pending']);
        app(PaymentService::class)->capture($payment,$entity);$this->assertSame('refunded',$payment->fresh()->status);$this->assertSame('pending',$enrollment->fresh()->status);
    }
}

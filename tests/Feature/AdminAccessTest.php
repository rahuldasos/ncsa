<?php

namespace Tests\Feature;

use App\Models\{User,Role,Category,Course,Subject,Question,ContentEntry,Enrollment,ExamAttempt,MarkAdjustment,Setting};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan,DB,Hash,Storage};
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        Settings::clear();
    }

    private function staff(array $permissions=['dashboard.view']): User
    {
        $role=Role::create(['name'=>'Test staff','slug'=>'test-'.uniqid(),'permissions'=>$permissions]);
        $user=User::create(['name'=>'Test Operator','email'=>uniqid().'@example.test','password'=>Hash::make('TestPassword9'),'is_student'=>false,'is_active'=>true,'must_change_password'=>false]);
        $user->roles()->attach($role);
        return $user;
    }

    private function course(): Course
    {
        $category=Category::create(['name'=>'Computer','slug'=>'computer','is_published'=>true]);
        return Course::create(['category_id'=>$category->id,'name'=>'Office Skills','slug'=>'office-skills','code'=>'NCSA-TEST','price_inr'=>5000,'price_usd'=>80,'pass_percentage'=>40,'is_published'=>true,'enrollment_enabled'=>false]);
    }

    public function test_staff_can_sign_in_with_their_original_password(): void
    {
        $staff = $this->staff();
        $staff->update(['must_change_password' => true]);

        $this->post('/login', ['login' => $staff->email, 'password' => 'TestPassword9'])
            ->assertRedirect('/admin/dashboard');
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_student_cannot_access_admin_dashboard(): void
    {
        $student=User::create(['name'=>'Student','email'=>'student@example.test','password'=>Hash::make('StudentPassword9'),'is_student'=>true,'is_active'=>true]);
        $this->actingAs($student)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_content_editor_can_manage_pages_but_not_courses_users_or_secrets(): void
    {
        $editor=$this->staff(['dashboard.view','content.manage']);
        $this->actingAs($editor)->get('/admin/pages')->assertOk();
        $this->get('/admin/courses')->assertForbidden();
        $this->post('/admin/users',['name'=>'Unauthorized','email'=>'unauthorized@example.test','password'=>'Password99'])->assertForbidden();
        $this->patch('/admin/settings/razorpay',['razorpay_mode'=>'live','razorpay_key_secret'=>'notallowed'])->assertForbidden();
        $this->assertDatabaseMissing('users',['email'=>'unauthorized@example.test']);
        $this->assertDatabaseMissing('settings',['key'=>'razorpay_key_secret']);
    }

    public function test_dashboard_hides_financial_totals_without_payment_permission(): void
    {
        $operator=$this->staff(['dashboard.view']);
        $this->actingAs($operator)->get('/admin/dashboard')->assertOk()->assertDontSee('Captured payment totals');
    }

    public function test_page_creation_sanitizes_html_and_attributes_publication_to_logged_in_editor(): void
    {
        $editor=$this->staff(['content.manage']);
        $this->actingAs($editor)->post('/admin/pages',['title'=>'About our academy','slug'=>'about-our-academy','status'=>'published','content'=>'<p>Useful learning</p><script>alert(1)</script><a href="javascript:alert(1)">bad link</a>','published_by'=>999])->assertRedirect();
        $page=ContentEntry::where('type','page')->where('slug','about-our-academy')->firstOrFail();
        $this->assertSame($editor->id,(int)$page->published_by);
        $this->assertStringContainsString('Useful learning',$page->content);
        $this->assertStringNotContainsString('<script',$page->content);
        $this->assertStringNotContainsString('javascript:',$page->content);
        $this->assertSame(0,(int)$page->sort_order);
    }

    public function test_course_cannot_open_enrollment_without_subject_pdfs_and_questions(): void
    {
        $editor=$this->staff(['courses.manage']);$course=$this->course();
        $this->actingAs($editor)->from('/admin/courses/'.$course->id.'/edit')->patch('/admin/courses/'.$course->id,['name'=>$course->name,'slug'=>$course->slug,'code'=>$course->code,'category_id'=>$course->category_id,'pass_percentage'=>40,'price_inr'=>5000,'is_published'=>1,'enrollment_enabled'=>1])->assertSessionHasErrors('enrollment_enabled');
        $this->assertFalse($course->fresh()->enrollment_enabled);
    }

    public function test_mcq_requires_four_options_and_correct_answer_in_range(): void
    {
        $editor=$this->staff(['exams.manage']);$course=$this->course();$subject=Subject::create(['course_id'=>$course->id,'title'=>'Basics','slug'=>'basics']);
        $this->actingAs($editor)->post('/admin/questions',['subject_id'=>$subject->id,'text'=>'What is a cell?','options'=>['One','Two','Three'],'correct_option'=>7,'marks'=>1])->assertSessionHasErrors(['options','correct_option']);
        $this->assertSame(0,Question::count());
        $this->post('/admin/questions',['subject_id'=>$subject->id,'text'=>'Choose A','options'=>['A','B','C','D'],'correct_option'=>0,'marks'=>2])->assertRedirect();
        $question=Question::firstOrFail();$this->assertCount(4,$question->options);$this->assertSame(0,(int)$question->correct_option);
    }

    public function test_gateway_secret_is_encrypted_and_never_prefilled_in_form(): void
    {
        $operator=$this->staff(['settings.manage']);
        $secret='rzp-secret-this-must-stay-private';
        $this->actingAs($operator)->patch('/admin/settings/razorpay',['razorpay_mode'=>'test','razorpay_key_id'=>'rzp_test_example','razorpay_key_secret'=>$secret])->assertRedirect();
        $row=Setting::where('key','razorpay_key_secret')->firstOrFail();
        $this->assertTrue($row->secret);$this->assertStringNotContainsString($secret,$row->value);$this->assertSame($secret,Settings::get('razorpay_key_secret'));
        $this->get('/admin/settings/razorpay')->assertOk()->assertDontSee($secret);
    }

    public function test_marks_cannot_exceed_subject_maximum(): void
    {
        $examiner=$this->staff(['results.manage']);$course=$this->course();
        $student=User::create(['name'=>'Student','email'=>'learner@example.test','password'=>Hash::make('Password999'),'is_student'=>true]);
        $subject=Subject::create(['course_id'=>$course->id,'title'=>'Basics','slug'=>'basics']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'NCSA-TEST-REG','status'=>'enrolled','amount'=>5000,'currency'=>'INR','country'=>'IN','course_snapshot'=>['subjects'=>[]]]);
        $attempt=ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>4,'total_marks'=>10,'submitted_at'=>now()]);
        $this->actingAs($examiner)->patch('/admin/results/'.$enrollment->id.'/subjects/'.$subject->id,['obtained_marks'=>11,'reason'=>'Checking maximum mark validation.'])->assertSessionHasErrors('obtained_marks');
        $this->assertSame('4.00',$attempt->fresh()->obtained_marks);$this->assertSame(0,MarkAdjustment::count());
    }

    public function test_navigation_menus_are_removed_from_website_management(): void
    {
        $editor=$this->staff(['content.manage']);
        $this->actingAs($editor)->get('/admin/pages')->assertOk()->assertDontSee('Navigation menus');
        $this->get('/admin/menus')->assertNotFound();
        $this->post('/admin/menus', ['title'=>'Header'])->assertNotFound();
    }

    public function test_staff_cannot_create_super_administrator_role(): void
    {
        $operator=$this->staff(['roles.manage']);
        $this->actingAs($operator)->post('/admin/roles',['name'=>'Elevated','slug'=>'super-admin','permissions'=>['roles.manage']])->assertForbidden();
        $this->assertDatabaseMissing('roles',['slug'=>'super-admin']);
    }

    private function studentWithEnrollment(): array
    {
        $student=User::create(['name'=>'Anita Sharma','email'=>'anita@example.test','mobile'=>'+919876543210','password'=>Hash::make('Password99'),'is_student'=>true,'is_active'=>true,'profile'=>['father_name'=>'Raj Sharma','mother_name'=>'Mira Sharma','gender'=>'Female','dob'=>'2001-05-12','country'=>'IN','country_code'=>'91','address'=>'12 College Road','district'=>'Pune','state'=>'Maharashtra','postal_code'=>'411001','qualification'=>'Higher Secondary','photo_path'=>'students/photo.png','signature_path'=>'students/signature.png','qualification_path'=>'students/qualification.pdf']]);
        $course=$this->course();
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'NCSA-PROFILE-TEST','status'=>'pending','amount'=>5000,'currency'=>'INR','country'=>'IN','course_snapshot'=>['name'=>$course->name,'code'=>$course->code,'subjects'=>[]]]);
        return [$student,$enrollment];
    }

    public function test_student_profile_and_enrollment_views_show_their_own_details(): void
    {
        [$student,$enrollment]=$this->studentWithEnrollment();$operator=$this->staff(['students.manage','enrollments.manage']);
        $this->actingAs($operator);
        $this->get('/admin/students/'.$student->id)->assertOk()->assertSee('Personal details')->assertSee('Contact &amp; address',false)->assertSee('Education &amp; account',false)->assertSee('Uploaded documents')->assertSee('Raj Sharma')->assertSee('Mira Sharma')->assertSee('12 May 2001')->assertSee('12 College Road')->assertSee('Higher Secondary')->assertSee('India')->assertSee('Edit student details')->assertDontSee('<pre>',false)->assertDontSee('User id')->assertDontSee('Course id');
        $this->get('/admin/enrollments/'.$enrollment->id)->assertOk()->assertSee('Anita Sharma')->assertSee('NCSA-PROFILE-TEST')->assertSee('Office Skills')->assertDontSee('Raj Sharma')->assertDontSee('Mira Sharma')->assertDontSee('12 College Road')->assertDontSee('Higher Secondary')->assertDontSee('profile[',false)->assertDontSee('<pre>',false);
        $this->get('/admin/enrollments')->assertOk()->assertSee('Anita Sharma')->assertSee('Office Skills')->assertDontSee('<th class="id-col">ID',false);
        $this->get('/admin/enrollments?q=Anita')->assertOk()->assertSee('NCSA-PROFILE-TEST');
        $this->get('/admin/students?q=9876543210')->assertOk()->assertSee('Anita Sharma');
        $this->get('/admin/enrollments/'.$enrollment->id.'/edit')->assertOk()->assertSee('Anita Sharma')->assertSee('name="course_id"',false)->assertSee('name="registration_number"',false)->assertDontSee('profile[qualification_path]',false);
        $this->get('/admin/students/create')->assertOk()->assertSee('Create student');
    }

    public function test_student_edit_updates_profile_and_preserves_documents_and_enrollment_history(): void
    {
        [$student,$enrollment]=$this->studentWithEnrollment();$operator=$this->staff(['students.manage','enrollments.manage']);$snapshot=$enrollment->course_snapshot;
        $this->actingAs($operator);
        foreach(['/admin/students/'.$student->id] as $url){
            $this->patch($url,['name'=>'Anita Updated','email'=>$student->email,'mobile'=>$student->mobile,'is_active'=>1,'profile'=>['father_name'=>'Raj Updated','mother_name'=>'Mira Sharma','gender'=>'Female','dob'=>'2001-05-12','country'=>'in','country_code'=>'91','address'=>'New address','district'=>'Pune','state'=>'Maharashtra','postal_code'=>'411002','qualification'=>'Graduate'],'amount'=>1,'status'=>'enrolled','user_id'=>$operator->id,'course_id'=>999])->assertRedirect($url)->assertSessionHasNoErrors();
            $fresh=$student->fresh();$this->assertSame('Raj Updated',$fresh->profile['father_name']);$this->assertSame('IN',$fresh->profile['country']);$this->assertSame('students/photo.png',$fresh->profile['photo_path']);
            $this->assertSame($snapshot,$enrollment->fresh()->course_snapshot);$this->assertSame('5000.00',$enrollment->fresh()->amount);$this->assertSame('pending',$enrollment->fresh()->status);$this->assertSame($student->id,(int)$enrollment->fresh()->user_id);
        }
    }

    public function test_enrollment_operator_can_review_and_edit_enrollment_but_not_student_profile(): void
    {
        [$student,$enrollment]=$this->studentWithEnrollment();$operator=$this->staff(['enrollments.manage']);
        $this->actingAs($operator)->get('/admin/enrollments/'.$enrollment->id)->assertOk()->assertDontSee('Edit student details');
        $this->get('/admin/enrollments/'.$enrollment->id.'/edit')->assertOk()->assertDontSee('profile[',false);
        $this->get('/admin/students/'.$student->id.'/edit')->assertForbidden();
        $this->patch('/admin/students/'.$student->id,['name'=>'Unauthorized'])->assertForbidden();
        $this->assertSame('Anita Sharma',$student->fresh()->name);
    }

    public function test_student_documents_are_private_and_replacements_are_validated(): void
    {
        Storage::fake('local');[$student,$enrollment]=$this->studentWithEnrollment();$operator=$this->staff(['students.manage']);
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        Storage::disk('local')->put('students/photo.png',$png);
        $this->actingAs($operator)->get('/admin/students/'.$student->id.'/files/photo')->assertOk()->assertHeader('Content-Type','image/png');
        $this->patch('/admin/students/'.$student->id,['name'=>$student->name,'email'=>$student->email,'is_active'=>1,'profile'=>['photo_path'=>UploadedFile::fake()->create('payload.html',1,'text/html')]])->assertSessionHasErrors('profile.photo_path');
        $upload=UploadedFile::fake()->createWithContent('replacement.png',$png);
        $this->patch('/admin/students/'.$student->id,['name'=>$student->name,'email'=>$student->email,'is_active'=>1,'profile'=>['photo_path'=>$upload]])->assertSessionHasNoErrors()->assertRedirect();
        $newPath=$student->fresh()->profile['photo_path'];$this->assertNotSame('students/photo.png',$newPath);Storage::disk('local')->assertExists($newPath);
        $this->assertSame('students/signature.png',$student->fresh()->profile['signature_path']);
        $this->actingAs($this->staff(['content.manage']))->get('/admin/students/'.$student->id.'/files/photo')->assertForbidden();
        $this->actingAs($student)->get('/admin/students/'.$student->id.'/files/photo')->assertForbidden();
        $this->actingAs($operator);$student->update(['profile'=>['photo_path'=>'../.env']]);
        $this->get('/admin/students/'.$student->id.'/files/photo')->assertNotFound();
    }

    public function test_related_admin_records_display_names_and_readable_payment_details(): void
    {
        [$student,$enrollment]=$this->studentWithEnrollment();$operator=$this->staff(['*']);$course=$enrollment->course;
        $subject=Subject::create(['course_id'=>$course->id,'title'=>'Spreadsheet essentials','slug'=>'spreadsheet-essentials']);
        $question=Question::create(['subject_id'=>$subject->id,'text'=>'Which option is correct?','options'=>['First','Second','Third','Fourth'],'correct_option'=>2,'marks'=>1]);
        $payment=\App\Models\Payment::create(['user_id'=>$student->id,'enrollment_id'=>$enrollment->id,'amount'=>1000,'currency'=>'INR','status'=>'captured','method'=>'upi','reference'=>'UPI-ADMIN-EXAMPLE','payer_name'=>'Raj Sharma','is_manual'=>true,'recorded_by'=>$operator->id,'paid_at'=>now()]);
        $this->actingAs($operator)->get('/admin/subjects/'.$subject->id)->assertOk()->assertSee('Office Skills')->assertDontSee('Course id');
        $this->get('/admin/questions/'.$question->id)->assertOk()->assertSee('Spreadsheet essentials')->assertSee('Option C')->assertDontSee('Subject id');
        $this->get('/admin/payments')->assertOk()->assertSee('Anita Sharma')->assertSee('NCSA-PROFILE-TEST')->assertSee('Paid');
        $this->get('/admin/payments/'.$payment->id)->assertOk()->assertSee('Anita Sharma')->assertSee('NCSA-PROFILE-TEST')->assertSee('UPI-ADMIN-EXAMPLE')->assertSee('UPI')->assertSee('Test Operator')->assertDontSee('User id')->assertDontSee('Enrollment id');
    }

    public function test_manual_payment_is_visible_to_student_with_correct_remaining_balance_and_receipt(): void
    {
        [$student,$enrollment]=$this->studentWithEnrollment();
        $payment=\App\Models\Payment::create(['user_id'=>$student->id,'enrollment_id'=>$enrollment->id,'amount'=>1000,'currency'=>'INR','status'=>'captured','method'=>'cash','reference'=>'CASH-RECEIPT-EXAMPLE','payer_name'=>'Raj Sharma','is_manual'=>true,'paid_at'=>now(),'metadata'=>['course_name'=>'Original Office Skills','registration_number'=>'ORIGINAL-REGISTRATION']]);
        $this->actingAs($student)->get('/student/payments/'.$enrollment->id)->assertOk()->assertSee('CASH-RECEIPT-EXAMPLE')->assertSee('Cash')->assertSee('4,000.00')->assertSee('1,000.00')->assertSee('Paid')->assertDontSee('Test transaction');
        $payment->load('enrollment.course','user');
        $receipt=view('pdf.receipt',compact('payment'))->render();
        $this->assertStringContainsString('CASH-RECEIPT-EXAMPLE',$receipt);
        $this->assertStringContainsString('Raj Sharma',$receipt);
        $this->assertStringContainsString('Cash',$receipt);
        $this->assertStringContainsString('Original Office Skills',$receipt);
        $this->assertStringContainsString('ORIGINAL-REGISTRATION',$receipt);
        $this->assertStringNotContainsString('TEST TRANSACTION',$receipt);
        $this->assertStringNotContainsString('Payment receipt #',$receipt);
    }
}

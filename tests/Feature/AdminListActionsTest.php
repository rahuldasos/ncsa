<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\{AuditLog, Category, ContentEntry, Course, Document, Enrollment, ExamAttempt, HardcopyRequest, LeadCall, MailDelivery, MarkAdjustment, Payment, Role, Subject, User};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan, DB, Hash};
use Tests\TestCase;

class AdminListActionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        $this->app['url']->forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        Settings::clear();
    }

    private function staff(array $permissions): User
    {
        $role=Role::create(['name'=>'Operator','slug'=>uniqid('operator-'),'permissions'=>$permissions]);
        $user=User::create(['name'=>'Operator','email'=>uniqid().'@example.test','password'=>Hash::make('Password99'),'is_student'=>false,'is_active'=>true]);
        $user->roles()->attach($role);
        return $user;
    }

    private function grant(User $user, array $permissions): void
    {
        $user->roles->first()->update(['permissions'=>$permissions]);
        $user->unsetRelation('roles');
    }

    private function enrollment(): array
    {
        $student=User::create(['name'=>'Student','email'=>uniqid().'@example.test','password'=>Hash::make('Password99'),'is_student'=>true,'is_active'=>true]);
        $category=Category::create(['name'=>'Skills','slug'=>uniqid('skills-')]);
        $course=Course::create(['category_id'=>$category->id,'name'=>'Office skills','slug'=>uniqid('course-'),'code'=>uniqid('C-')]);
        $subject=Subject::create(['course_id'=>$course->id,'title'=>'Basics','slug'=>'basics']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>Enrollment::generateRegistrationNumber(),'country'=>'IN','currency'=>'INR','amount'=>1000,'status'=>'completed','completed_at'=>now(),'course_snapshot'=>['name'=>$course->name,'pass_percentage'=>40,'subjects'=>[['id'=>$subject->id,'title'=>'Basics','questions'=>[['marks'=>10]]]]]]);
        return [$student,$course,$subject,$enrollment];
    }

    private function hardcopy(Enrollment $enrollment, array $extra=[]): HardcopyRequest
    {
        return HardcopyRequest::create(array_replace(['enrollment_id'=>$enrollment->id,'user_id'=>$enrollment->user_id,'course_id'=>$enrollment->course_id,'registration_number'=>$enrollment->registration_number,'student_name'=>'Student','course_name'=>'Office skills','delivery_address'=>['recipient'=>'Student','address'=>'Test address','district'=>'Malda','postal_code'=>'732125','country'=>'IN','mobile'=>'+919876543210'],'document_types'=>['marksheet'],'status'=>'requested'],$extra));
    }

    public function test_icons_archive_and_permanent_delete_follow_their_permissions(): void
    {
        $page=ContentEntry::create(['type'=>'page','title'=>'Page','slug'=>'page','status'=>'published']);
        $user=$this->staff(['pages.view']);
        $this->actingAs($user)->get('/admin/pages')->assertOk()->assertSee('list-action-view')
            ->assertDontSee('list-action-edit')->assertDontSee('list-action-archive')->assertDontSee('list-action-delete');
        $this->delete('/admin/pages/'.$page->id)->assertForbidden();
        $this->patch('/admin/pages/'.$page->id.'/archive')->assertForbidden();
        $this->grant($user,['pages.view','pages.edit']);
        $this->get('/admin/pages')->assertOk()->assertSee('list-action-edit')->assertSee('list-action-archive')->assertDontSee('list-action-delete');
        $this->patch('/admin/pages/'.$page->id.'/archive')->assertRedirect();
        $this->assertSame('draft',$page->fresh()->status);
        $this->delete('/admin/pages/'.$page->id)->assertForbidden();
        $this->grant($user,['pages.view','pages.delete']);
        $this->get('/admin/pages')->assertOk()->assertSee('list-action-delete')->assertDontSee('list-action-archive');
        $this->delete('/admin/pages/'.$page->id)->assertRedirect();
        $this->assertDatabaseMissing('content_entries',['id'=>$page->id]);
        $this->assertDatabaseHas('audit_logs',['action'=>'pages.deleted']);
    }

    public function test_view_only_cannot_delete_from_any_list_endpoint(): void
    {
        $modules=array_merge(array_keys(AdminController::resourcePaths()),['payments','exam-attempts','results','documents','audit-logs','mail-deliveries','daily-operations','form-leads','hardcopy-requests','media']);
        $this->actingAs($this->staff(array_map(fn($module)=>$module.'.view',$modules)));
        foreach($modules as $module){
            $path=in_array($module,['daily-operations','form-leads'])?'leads/'.$module:$module;
            $this->delete('/admin/'.$path.'/999')->assertForbidden();
        }
    }

    public function test_deleting_payments_recalculates_partial_and_unpaid_access(): void
    {
        [,,,$enrollment]=$this->enrollment();
        $base=['enrollment_id'=>$enrollment->id,'user_id'=>$enrollment->user_id,'currency'=>'INR','status'=>'captured','mode'=>'manual','is_manual'=>true];
        $first=Payment::create($base+['amount'=>100]);
        $last=Payment::create($base+['amount'=>900]);
        $user=$this->staff(['payments.view','payments.delete']);
        $this->actingAs($user)->get('/admin/payments')->assertOk()->assertSee('list-action-delete');
        $this->delete('/admin/payments/'.$last->id)->assertRedirect();
        $fresh=$enrollment->fresh();
        $this->assertSame('partial',$fresh->paymentStatus());
        $this->assertTrue($fresh->canAccessLearning());
        $this->assertFalse($fresh->canAccessExams());
        $this->delete('/admin/payments/'.$first->id)->assertRedirect();
        $this->assertSame('pending',$enrollment->fresh()->status);
        $this->assertFalse($enrollment->fresh()->canAccessLearning());
    }

    public function test_result_deletion_removes_attempts_revokes_documents_and_keeps_enrollment(): void
    {
        [,, $subject,$enrollment]=$this->enrollment();
        $user=$this->staff(['results.view','results.delete']);
        $attempt=ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>9,'total_marks'=>10]);
        MarkAdjustment::create(['exam_attempt_id'=>$attempt->id,'user_id'=>$user->id,'previous_marks'=>8,'new_marks'=>9,'reason'=>'Correction']);
        $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>'marksheet','serial'=>'RESULT-1','status'=>'current','snapshot'=>[]]);
        $this->actingAs($user)->get('/admin/results')->assertOk()->assertSee('list-action-view')->assertSee('list-action-delete');
        $this->delete('/admin/results/'.$enrollment->id)->assertRedirect();
        $this->assertDatabaseMissing('exam_attempts',['id'=>$attempt->id]);
        $this->assertDatabaseCount('mark_adjustments',0);
        $this->assertSame('revoked',$document->fresh()->status);
        $this->assertSame('enrolled',$enrollment->fresh()->status);
        $this->assertNull($enrollment->fresh()->completed_at);
    }

    public function test_attempt_deletion_affects_only_that_attempt(): void
    {
        [,$course,$subject,$enrollment]=$this->enrollment();
        $second=Subject::create(['course_id'=>$course->id,'title'=>'Advanced','slug'=>'advanced']);
        $base=['enrollment_id'=>$enrollment->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>8,'total_marks'=>10];
        $first=ExamAttempt::create($base+['subject_id'=>$subject->id]);
        $other=ExamAttempt::create($base+['subject_id'=>$second->id]);
        $this->actingAs($this->staff(['exam-attempts.delete']))->delete('/admin/exam-attempts/'.$first->id)->assertRedirect();
        $this->assertDatabaseMissing('exam_attempts',['id'=>$first->id]);
        $this->assertDatabaseHas('exam_attempts',['id'=>$other->id]);
    }

    public function test_linked_history_and_protected_accounts_are_preserved(): void
    {
        [$student,$course,,$enrollment]=$this->enrollment();
        $user=$this->staff(['courses.delete','students.delete','users.delete','roles.delete','enrollments.delete']);
        $this->actingAs($user)->delete('/admin/courses/'.$course->id)->assertSessionHasErrors('delete');
        $this->delete('/admin/students/'.$student->id)->assertSessionHasErrors('delete');
        $this->delete('/admin/users/'.$user->id)->assertSessionHasErrors('delete');
        $this->delete('/admin/roles/'.$user->roles->first()->id)->assertSessionHasErrors('delete');
        $this->hardcopy($enrollment);
        $this->delete('/admin/enrollments/'.$enrollment->id)->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('courses',['id'=>$course->id]);
        $this->assertDatabaseHas('users',['id'=>$student->id]);
        $this->assertDatabaseHas('enrollments',['id'=>$enrollment->id]);
    }

    public function test_leads_and_hardcopy_lists_use_icons_and_scoped_delete(): void
    {
        [,,,$enrollment]=$this->enrollment();
        $hardcopy=$this->hardcopy($enrollment);
        $call=LeadCall::create(['mobile'=>'9876543210','name'=>'Test caller','status'=>'connected','called_by'=>'Operator']);
        $lead=ContentEntry::create(['type'=>'enquiry','title'=>'Test lead','slug'=>'lead','status'=>'new','content'=>'Question']);
        $page=ContentEntry::create(['type'=>'page','title'=>'Page','slug'=>'page']);
        $user=$this->staff(['daily-operations.view','form-leads.view','hardcopy-requests.view']);
        $this->actingAs($user)->get('/admin/leads/daily-operations')->assertOk()->assertSee('list-action-view')->assertDontSee('list-action-delete');
        $this->get('/admin/leads/daily-operations/'.$call->id)->assertOk()->assertSee('View call #'.$call->id)->assertDontSee('Save call');
        $this->get('/admin/leads/form-leads')->assertOk()->assertSee('list-action-view')->assertDontSee('list-action-delete');
        $this->get('/admin/hardcopy-requests')->assertOk()->assertSee('list-action-view')->assertDontSee('list-action-delete');
        $this->grant($user,['daily-operations.view','daily-operations.delete','form-leads.view','form-leads.delete','hardcopy-requests.view','hardcopy-requests.delete']);
        $this->get('/admin/leads/daily-operations')->assertOk()->assertSee('list-action-delete');
        $this->get('/admin/hardcopy-requests')->assertOk()->assertSee('list-action-delete');
        $this->delete('/admin/leads/form-leads/'.$page->id)->assertNotFound();
        $this->delete('/admin/leads/form-leads/'.$lead->id)->assertRedirect();
        $this->delete('/admin/leads/daily-operations/'.$call->id)->assertRedirect();
        $this->delete('/admin/hardcopy-requests/'.$hardcopy->id)->assertRedirect();
        $this->assertDatabaseMissing('lead_calls',['id'=>$call->id]);
        $this->assertDatabaseMissing('hardcopy_requests',['id'=>$hardcopy->id]);
        $this->assertDatabaseMissing('content_entries',['id'=>$lead->id]);
        $this->assertDatabaseHas('content_entries',['id'=>$page->id]);
    }

    public function test_processed_hardcopies_protect_results_and_dispatched_documents(): void
    {
        [,, $subject,$enrollment]=$this->enrollment();
        $attempt=ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'status'=>'submitted','question_snapshot'=>[]]);
        $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>'marksheet','serial'=>'PROTECTED','status'=>'current','snapshot'=>[]]);
        $this->hardcopy($enrollment,['status'=>'dispatched','dispatched_document_ids'=>[$document->id]]);
        $this->actingAs($this->staff(['results.delete','documents.delete']))->delete('/admin/results/'.$enrollment->id)->assertSessionHasErrors('delete');
        $this->delete('/admin/documents/'.$document->id)->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('exam_attempts',['id'=>$attempt->id]);
        $this->assertSame('current',$document->fresh()->status);
    }

    public function test_audit_view_does_not_grant_delete_and_other_operation_rows_can_be_deleted(): void
    {
        $user=$this->staff(['audit.view','mail-deliveries.view']);
        $log=AuditLog::create(['action'=>'test.event']);
        $mail=MailDelivery::create(['to'=>'student@example.test','subject'=>'Test','template'=>'general','payload'=>'{}','status'=>'failed']);
        $this->actingAs($user)->get('/admin/audit-logs')->assertOk()->assertDontSee('list-action-delete');
        $this->delete('/admin/audit-logs/'.$log->id)->assertForbidden();
        $this->grant($user,['audit-logs.delete','mail-deliveries.delete']);
        $this->delete('/admin/audit-logs/'.$log->id)->assertRedirect();
        $this->delete('/admin/mail-deliveries/'.$mail->id)->assertRedirect();
        $this->assertDatabaseMissing('audit_logs',['id'=>$log->id]);
        $this->assertDatabaseMissing('mail_deliveries',['id'=>$mail->id]);
    }

    public function test_media_delete_is_scoped_to_uploads_and_requires_permission(): void
    {
        $filename='test-delete-'.uniqid().'.png';
        $path=public_path('assets/uploads/'.$filename);
        file_put_contents($path,'test image');
        try {
            $user=$this->staff(['media.view']);
            $this->actingAs($user)->delete('/admin/media/'.$filename)->assertForbidden();
            $this->assertFileExists($path);
            $this->grant($user,['media.view','media.delete']);
            $this->delete('/admin/media/'.$filename)->assertRedirect('/admin/media');
            $this->assertFileDoesNotExist($path);
            $this->delete('/admin/media/..%2F..%2F.env')->assertNotFound();
        } finally {
            if(is_file($path))unlink($path);
        }
    }
}

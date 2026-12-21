<?php

namespace Tests\Feature;

use App\Models\{User,Category,Course,Subject,Enrollment,ExamAttempt};
use App\Services\{DocumentService,Settings};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Storage};
use Tests\TestCase;

class EnrollmentBlockingTest extends TestCase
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

    public function test_regenerating_documents_does_not_unblock_an_enrollment(): void
    {
        $student=User::create(['name'=>'Blocked Student','email'=>'blocked@example.test','password'=>Hash::make('Private1234'),'is_student'=>true,'is_active'=>true,'must_change_password'=>false]);
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);
        $course=Course::create(['category_id'=>$category->id,'name'=>'Office Skills','slug'=>'office-skills','code'=>'NCSA-BLOCK','price_inr'=>100,'pass_percentage'=>40]);
        $subject=Subject::create(['course_id'=>$course->id,'title'=>'Foundations','slug'=>'foundations']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'NCSA-BLOCKED-TEST','status'=>'suspended','blocked_from_status'=>'enrolled','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>['name'=>$course->name,'code'=>$course->code,'pass_percentage'=>40,'subjects'=>[['id'=>$subject->id,'title'=>$subject->title,'questions'=>[['marks'=>10]]]]]]);
        $enrollment->payments()->create(['user_id'=>$student->id,'amount'=>100,'currency'=>'INR','status'=>'captured','mode'=>'manual','is_manual'=>true]);
        ExamAttempt::create(['enrollment_id'=>$enrollment->id,'subject_id'=>$subject->id,'status'=>'submitted','question_snapshot'=>[],'obtained_marks'=>10,'total_marks'=>10,'submitted_at'=>now()]);

        $documents=app(DocumentService::class)->regenerate($enrollment);

        $fresh=$enrollment->fresh();
        $this->assertSame('suspended',$fresh->status);
        $this->assertSame('completed',$fresh->blocked_from_status);
        $this->assertNotNull($fresh->completed_at);
        $this->assertCount(2,$documents);
        $this->actingAs($student)->get('/student/courses/'.$enrollment->id.'/subjects')->assertForbidden();
        $this->get('/student/results/'.$enrollment->id)->assertForbidden();
    }
}

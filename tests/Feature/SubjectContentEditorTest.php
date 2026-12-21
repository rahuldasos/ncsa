<?php
namespace Tests\Feature;

use App\Models\{Category,Course,Subject,Question,Enrollment,Role,User};
use App\Services\{AcademicService,Settings};
use Illuminate\Support\Facades\{Artisan,DB,Hash,URL};
use Tests\TestCase;

class SubjectContentEditorTest extends TestCase
{
    private Subject $subject;
    private Course $course;
    private User $staff;
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        URL::forceRootUrl('http://localhost');DB::purge('sqlite');Artisan::call('migrate',['--force'=>true]);Settings::clear();
        $this->staff=User::create(['name'=>'Editor','email'=>'editor@example.test','password'=>Hash::make('Password99'),'is_student'=>false,'is_active'=>true,'must_change_password'=>false]);
        $role=Role::create(['name'=>'Editor','slug'=>'editor','permissions'=>['courses.manage']]);$this->staff->roles()->attach($role);$this->actingAs($this->staff);
        $category=Category::create(['name'=>'Computing','slug'=>'computing','is_published'=>true]);
        $this->course=Course::create(['category_id'=>$category->id,'name'=>'Test Course','slug'=>'test-course','code'=>'TEST','pass_percentage'=>40,'is_published'=>true]);
        $this->subject=Subject::create(['course_id'=>$this->course->id,'title'=>'Subject One','slug'=>'subject-one','pdf_path'=>'subjects/test.pdf','is_published'=>true])->fresh();
        Question::create(['subject_id'=>$this->subject->id,'text'=>'Choose A','options'=>['A','B','C','D'],'correct_option'=>0,'marks'=>10]);
    }
    private function saveContent(string $content,string $mode)
    {
        return $this->patch('/admin/subjects/'.$this->subject->id,['course_id'=>$this->course->id,'title'=>$this->subject->title,'slug'=>$this->subject->slug,'is_published'=>true,'sort_order'=>0,'content'=>$content,'content_mode'=>$mode]);
    }
    private function html(): string
    {
        return "\n<style>body{background:#135724}h2{color:#fedcba}</style><section class=\"custom-subject\"><h2>Saved subject HTML</h2></section>\n";
    }
    public function test_custom_subject_html_saves_and_previews_without_losing_its_styles(): void
    {
        $this->saveContent($this->html(),'html')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($this->html(),$this->subject->fresh()->content);
        $this->assertSame('html',$this->subject->fresh()->content_mode);
        $this->get('/admin/subjects/'.$this->subject->id.'/edit')->assertOk()->assertSee('data-course-mode-field',false)->assertSee('value="html"',false);
        $this->get('/admin/subjects/'.$this->subject->id)->assertOk()->assertSee('data-course-html-frame',false);
        $response=$this->get('/admin/subjects/'.$this->subject->id.'/html-content')->assertOk()->assertSee('<style>body{background:#135724}',false);
        $this->assertStringContainsString('sandbox allow-scripts',$response->headers->get('Content-Security-Policy'));
        $this->get('/courses/'.$this->course->slug)->assertOk()->assertDontSee('body{background:#135724}')->assertSee('Saved subject HTML');
    }
    public function test_visual_subjects_keep_normal_formatting_and_invalid_modes_are_rejected(): void
    {
        $this->assertSame('visual',$this->subject->content_mode);
        $this->saveContent('<h2>Visual subject</h2><script>alert(1)</script>','visual')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertStringNotContainsString('<script',$this->subject->fresh()->content);
        $this->get('/admin/subjects/'.$this->subject->id)->assertOk()->assertDontSee('data-course-html-frame',false);
        $this->saveContent('invalid','unknown')->assertSessionHasErrors('content_mode');
    }

    public function test_subject_visual_formatting_is_preserved_in_enrollment_snapshots(): void
    {
        $html='<p style="text-align:right"><span style="font-size:24px;color:#123456">Styled subject</span></p><span data-course-equation="x^2">x^2</span><video data-course-video="true" controls src="http://localhost/lesson.mp4"></video>';
        $this->saveContent($html,'visual')->assertRedirect()->assertSessionHasNoErrors();
        $saved=$this->subject->fresh()->content;
        $this->assertStringContainsString('font-size:24px',$saved);
        $this->assertStringContainsString('data-course-equation="x^2"',$saved);
        $this->assertStringContainsString('<video',$saved);
        $snapshot=app(AcademicService::class)->captureSnapshot($this->course);
        $this->assertSame($saved,$snapshot['subjects'][0]['content']);
        $this->get('/admin/subjects/'.$this->subject->id)->assertOk()->assertSee('font-size:24px',false)->assertSee('course-content.js',false);
    }
    public function test_students_receive_their_saved_subject_html_and_access_remains_restricted(): void
    {
        $this->saveContent($this->html(),'html')->assertSessionHasNoErrors();
        $student=User::create(['name'=>'Student','email'=>'student@example.test','password'=>Hash::make('Password99'),'is_student'=>true,'is_active'=>true,'must_change_password'=>false]);
        $snapshot=app(AcademicService::class)->captureSnapshot($this->course);
        $this->assertSame('html',$snapshot['subjects'][0]['content_mode']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$this->course->id,'registration_number'=>'SUBJECT-HTML','status'=>'enrolled','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>$snapshot]);
        $this->subject->update(['content'=>'<p>Changed live content</p>']);
        $this->actingAs($student);
        $url='/student/courses/'.$enrollment->id.'/subjects/'.$this->subject->id;
        $this->get($url)->assertOk()->assertSee('data-course-html-frame',false);
        $response=$this->get($url.'/html-content')->assertOk()->assertSee('Saved subject HTML')->assertDontSee('Changed live content');
        $this->assertStringContainsString('sandbox allow-scripts',$response->headers->get('Content-Security-Policy'));
        $enrollment->update(['status'=>'suspended']);$this->get($url.'/html-content')->assertForbidden();
        $enrollment->update(['status'=>'enrolled','user_id'=>$this->staff->id]);$this->get($url.'/html-content')->assertForbidden();
        $enrollment->update(['user_id'=>$student->id]);
        unset($snapshot['subjects'][0]['content_mode']);$snapshot['subjects'][0]['content']='<p>Legacy subject content</p>';
        $enrollment->update(['course_snapshot'=>$snapshot]);
        $this->get($url)->assertOk()->assertSee('Legacy subject content')->assertDontSee('data-course-html-frame',false);
        $this->get($url.'/html-content')->assertNotFound();
    }
}

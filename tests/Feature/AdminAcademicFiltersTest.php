<?php

namespace Tests\Feature;

use App\Models\{User,Role,Category,Course,Subject,Question};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan,DB,Hash};
use Tests\TestCase;

class AdminAcademicFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');DB::purge('sqlite');Artisan::call('migrate',['--force'=>true]);Settings::clear();
        $admin=User::create(['name'=>'Academic Admin','email'=>'academic-admin@example.test','password'=>Hash::make('Secret99'),'is_student'=>false,'is_active'=>true,'must_change_password'=>false]);
        $role=Role::create(['name'=>'Academic','slug'=>'academic-filter-test','permissions'=>['courses.manage','exams.manage']]);$admin->roles()->attach($role);$this->actingAs($admin);
    }

    private function fixture(): array
    {
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);$items=[];
        foreach(['Office Skills','Computer Skills'] as $index=>$name){
            $course=Course::create(['category_id'=>$category->id,'name'=>$name,'slug'=>'course-'.$index,'code'=>'FILTER-'.$index]);
            $subject=Subject::create(['course_id'=>$course->id,'title'=>'Basics','slug'=>'basics']);
            $question=Question::create(['subject_id'=>$subject->id,'text'=>$name.' question','options'=>['A','B','C','D'],'correct_option'=>0,'marks'=>1]);
            $items[]=[$course,$subject,$question];
        }
        return $items;
    }

    public function test_questions_filter_by_subject_and_keep_search_and_pagination(): void
    {
        [[$course,$subject,$question],[$otherCourse,$otherSubject,$otherQuestion]]=$this->fixture();
        $this->get('/admin/questions?subject_id='.$subject->id)->assertOk()->assertViewHas('records',fn($records)=>$records->count()===1&&(int)$records->first()->id===$question->id)->assertSee('All subjects')->assertSee('Basics · Office Skills')->assertSee('searchable-selects.js');
        for($i=0;$i<23;$i++)Question::create(['subject_id'=>$subject->id,'text'=>'Pagination question '.$i,'options'=>['A','B','C','D'],'correct_option'=>0,'marks'=>1]);
        $this->get('/admin/questions?subject_id='.$subject->id.'&q=Pagination')->assertOk()->assertViewHas('records',fn($records)=>$records->total()===23)->assertSee('subject_id='.$subject->id,false)->assertSee('q=Pagination',false);
        $this->get('/admin/questions?subject_id='.$subject->id.'&q=Computer')->assertOk()->assertViewHas('records',fn($records)=>$records->isEmpty());
    }

    public function test_subjects_filter_by_course_and_nested_routes_keep_their_scope(): void
    {
        [[$course,$subject],[$otherCourse,$otherSubject]]=$this->fixture();
        $this->get('/admin/subjects?course_id='.$course->id)->assertOk()->assertViewHas('records',fn($records)=>$records->count()===1&&(int)$records->first()->id===$subject->id)->assertSee('All courses')->assertSee('Office Skills · FILTER-0');
        $this->get('/admin/courses/'.$course->id.'/subjects?course_id='.$otherCourse->id)->assertOk()->assertViewHas('records',fn($records)=>$records->isEmpty());
        $this->get('/admin/subjects?course_id='.$course->id.'&q=missing')->assertOk()->assertViewHas('records',fn($records)=>$records->isEmpty());
    }

    public function test_filters_reject_invalid_values_and_remain_permission_protected(): void
    {
        $this->fixture();
        $this->getJson('/admin/questions?subject_id[]=1')->assertUnprocessable()->assertJsonValidationErrors('subject_id');
        $this->getJson('/admin/subjects?course_id=99999')->assertUnprocessable()->assertJsonValidationErrors('course_id');
        $student=User::create(['name'=>'Student','email'=>'student@example.test','password'=>Hash::make('Secret99'),'is_student'=>true,'is_active'=>true,'must_change_password'=>false]);
        $this->actingAs($student)->get('/admin/questions')->assertForbidden();$this->get('/admin/subjects')->assertForbidden();
    }
}

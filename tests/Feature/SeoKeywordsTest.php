<?php

namespace Tests\Feature;

use App\Models\{Category,ContentEntry,Course,Role,User};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan,DB,Hash,URL};
use Tests\TestCase;

class SeoKeywordsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        Settings::clear();
        $admin=User::create(['name'=>'SEO Admin','email'=>'seo@example.test','password'=>Hash::make('Secret99'),'is_student'=>false,'is_active'=>true,'must_change_password'=>false]);
        $role=Role::create(['name'=>'SEO Editor','slug'=>'seo-editor','permissions'=>['courses.manage','content.manage','settings.manage']]);
        $admin->roles()->attach($role);
        $this->actingAs($admin);
    }

    public static function seoResources(): array
    {
        return [
            'course categories'=>['course-categories',Category::class,'course-categories',['name'=>'SEO category']],
            'courses'=>['courses',Course::class,'courses',['name'=>'SEO course','pass_percentage'=>40]],
            'pages'=>['pages',ContentEntry::class,'pages',['title'=>'SEO page','status'=>'published']],
            'notices'=>['notices',ContentEntry::class,'notices',['title'=>'SEO notice','status'=>'published']],
            'jobs'=>['jobs',ContentEntry::class,'jobs',['title'=>'SEO job','status'=>'published']],
            'gallery albums'=>['gallery-albums',ContentEntry::class,'gallery',['title'=>'SEO gallery','status'=>'published']],
        ];
    }

    /** @dataProvider seoResources */
    public function test_keywords_save_in_each_seo_section_and_reach_public_metadata(string $resource,string $model,string $publicPath,array $payload): void
    {
        if($resource==='courses')$payload['category_id']=Category::create(['name'=>'Courses','slug'=>'courses'])->id;
        $payload+=['slug'=>'seo-keywords','is_published'=>true,'seo'=>['title'=>'SEO title','description'=>'SEO description','keywords'=>' skill training, , Online learning, SKILL TRAINING, & "courses" , ']];
        $expected='skill training, Online learning, & "courses"';
        $publicUrl=$resource==='pages'?'/seo-keywords':'/'.$publicPath.'/seo-keywords';

        $this->get('/admin/'.$resource.'/create')->assertOk()->assertSee('name="seo[keywords]"',false);
        $this->post('/admin/'.$resource,$payload)->assertSessionHasNoErrors()->assertRedirect();
        $record=$model::where('slug','seo-keywords')->firstOrFail();
        $this->assertSame($expected,$record->seo['keywords']);
        $this->get('/admin/'.$resource.'/'.$record->id.'/edit')->assertOk()->assertSee(e($expected),false);
        $this->get($publicUrl)->assertOk()->assertSee('<meta name="keywords" content="'.e($expected).'">',false);

        $payload['seo']['keywords']='updated phrase, course skills';
        $this->patch('/admin/'.$resource.'/'.$record->id,$payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->get($publicUrl)->assertOk()->assertSee('<meta name="keywords" content="updated phrase, course skills">',false)->assertDontSee('<meta name="keywords" content="'.e($expected).'">',false);
    }

    public function test_default_keywords_save_and_apply_only_when_page_keywords_are_empty(): void
    {
        $this->get('/admin/settings/seo')->assertOk()->assertSee('name="seo_keywords"',false);
        $this->patch('/admin/settings/seo',['seo_keywords'=>' academy skills, , online courses, Academy Skills '])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('academy skills, online courses',Settings::get('seo_keywords'));
        $this->get('/')->assertOk()->assertSee('<meta name="keywords" content="academy skills, online courses">',false);

        $page=ContentEntry::create(['type'=>'page','title'=>'Keywords','slug'=>'keywords','status'=>'published','seo'=>['keywords'=>'page phrase']]);
        $this->get('/keywords')->assertOk()->assertSee('<meta name="keywords" content="page phrase">',false)->assertDontSee('<meta name="keywords" content="academy skills, online courses">',false);
        $this->patch('/admin/pages/'.$page->id,['title'=>'Keywords','slug'=>'keywords','status'=>'published','seo'=>['keywords'=>' , , ']])->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/keywords')->assertOk()->assertSee('<meta name="keywords" content="academy skills, online courses">',false);

        $this->patch('/admin/settings/seo',['seo_keywords'=>''])->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/keywords')->assertOk()->assertDontSee('<meta name="keywords"',false);
    }

    public function test_keyword_inputs_reject_arrays_and_excessive_length(): void
    {
        foreach([['unexpected'],str_repeat('x',2001)] as $invalid){
            $this->post('/admin/pages',['title'=>'Invalid','status'=>'draft','seo'=>['keywords'=>$invalid]])->assertSessionHasErrors('seo.keywords');
            $this->patch('/admin/settings/seo',['seo_keywords'=>$invalid])->assertSessionHasErrors('seo_keywords');
        }
        $this->assertSame(0,ContentEntry::where('title','Invalid')->count());
        $this->assertNull(Settings::get('seo_keywords'));
    }
}

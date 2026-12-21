<?php
namespace Tests\Feature;

use App\Models\{Category,Course,Role,User};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan,DB,Hash,URL};
use Tests\TestCase;

class CourseContentEditorTest extends TestCase
{
    private Course $course;
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        URL::forceRootUrl('http://localhost');DB::purge('sqlite');Artisan::call('migrate',['--force'=>true]);Settings::clear();
        $staff=User::create(['name'=>'Course Editor','email'=>'editor@example.test','password'=>Hash::make('Password99'),'is_student'=>false,'is_active'=>true,'must_change_password'=>false]);
        $role=Role::create(['name'=>'Editor','slug'=>'editor','permissions'=>['courses.manage']]);$staff->roles()->attach($role);$this->actingAs($staff);
        $category=Category::create(['name'=>'Computing','slug'=>'computing','is_published'=>true]);
        $this->course=Course::create(['category_id'=>$category->id,'name'=>'Editor Course','slug'=>'editor-course','code'=>'EDITOR','pass_percentage'=>40,'is_published'=>true,'enrollment_enabled'=>false])->fresh();
    }
    private function saveContent(string $content,string $mode)
    {
        return $this->patch('/admin/courses/'.$this->course->id,['name'=>$this->course->name,'slug'=>$this->course->slug,'code'=>$this->course->code,'category_id'=>$this->course->category_id,'pass_percentage'=>40,'is_published'=>true,'content'=>$content,'content_mode'=>$mode]);
    }
    public function test_custom_source_and_styles_survive_saving_and_reopening(): void
    {
        $html="\n<!doctype html><html><head><style>body{background:red}h2{color:green}</style></head><body><section class=\"custom\"><h2>My course</h2></section></body></html>\n";
        $this->saveContent($html,'html')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($html,$this->course->fresh()->content);
        $this->assertSame('html',$this->course->fresh()->content_mode);
        $this->get('/admin/courses/'.$this->course->id.'/edit')->assertOk()->assertSee('data-course-mode-field',false)->assertSee('value="html"',false);
        $this->get('/admin/courses/'.$this->course->id)->assertOk()->assertSee('data-course-html-frame',false);
        $this->get('/courses/'.$this->course->slug)->assertOk()->assertSee('data-course-html-frame',false);
        $this->get('/courses/'.$this->course->id.'/html-content')->assertOk()->assertSee('<style>body{background:red}h2{color:green}</style>',false);
    }
    public function test_visual_only_content_uses_normal_site_rendering_and_sanitization(): void
    {
        $this->saveContent('<h2>Visual course</h2><p>Course details</p><script>alert(1)</script>','visual')->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('visual',$this->course->fresh()->content_mode);
        $this->assertStringNotContainsString('<script',$this->course->fresh()->content);
        $this->get('/courses/'.$this->course->slug)->assertOk()->assertSee('<div class="rich-content">',false)->assertDontSee('data-course-html-frame',false);
    }
    public function test_editing_frame_blocks_scripts_and_requires_course_permission(): void
    {
        $response=$this->get('/admin/course-editor-frame')->assertOk();
        $this->assertStringContainsString("script-src 'none'",$response->headers->get('Content-Security-Policy'));
        auth()->logout();
        $this->get('/admin/course-editor-frame')->assertRedirect('/login');
    }
    public function test_invalid_mode_is_rejected(): void
    {
        $this->saveContent('<p>Details</p>','invalid')->assertSessionHasErrors('content_mode');
        $this->assertSame('visual',$this->course->fresh()->content_mode);
    }

    public function test_visual_formatting_media_and_equations_survive_saving(): void
    {
        $html='<p style="text-align:center"><span style="font-family:Georgia;font-size:28px;color:#123456;background-color:#ffff00"><u><s>Rich text</s></u></span></p>'
            .'<ul data-course-checklist="true"><li><span data-course-check="true" role="checkbox" aria-checked="true">☑</span>Learn</li></ul>'
            .'<video data-course-video="true" controls preload="metadata" src="http://localhost/assets/uploads/lesson.mp4"></video>'
            .'<iframe data-course-video="true" title="Course video" src="https://www.youtube-nocookie.com/embed/abcdefghijk" allowfullscreen></iframe>'
            .'<p><a href="http://localhost/assets/uploads/notes.pdf" download="notes.pdf">Notes</a> <span data-course-equation="\frac{a}{b}">\frac{a}{b}</span></p>'
            .'<pre><code>&lt;h1&gt;Example&lt;/h1&gt;</code></pre><blockquote><p>Quote</p></blockquote>';
        $this->saveContent($html,'visual')->assertRedirect()->assertSessionHasNoErrors();
        $saved=$this->course->fresh()->content;
        foreach(['font-family:Georgia','font-size:28px','text-align:center','data-course-checklist','data-course-check="true"','<video','controls','youtube-nocookie.com/embed/abcdefghijk','download="notes.pdf"','data-course-equation','<pre>','<blockquote>'] as $expected) $this->assertStringContainsString($expected,$saved);
        $this->get('/courses/'.$this->course->slug)->assertOk()->assertSee('course-content.js',false)->assertSee('data-course-equation',false);
        $this->assertSame('visual',$this->course->fresh()->content_mode);
    }

    public function test_visual_content_still_strips_scripts_handlers_and_unapproved_embeds(): void
    {
        $this->saveContent('<p onclick="alert(1)">Safe</p><script>alert(1)</script><iframe src="https://example.test/unsafe"></iframe><a href="javascript:alert(1)">Bad</a>','visual')
            ->assertRedirect()->assertSessionHasNoErrors();
        $saved=$this->course->fresh()->content;
        foreach(['onclick','<script','example.test/unsafe','javascript:'] as $unsafe) $this->assertStringNotContainsString($unsafe,$saved);
        $this->assertSame('<p>Page text</p>',\App\Services\Html::clean('<p style="font-size:28px">Page text</p>'));
    }

    public function test_editor_uploads_are_restricted_to_editors_and_supported_file_types(): void
    {
        $originalPublic=public_path();
        $temporary=storage_path('framework/testing/editor-public-'.uniqid());
        mkdir($temporary.'/assets/uploads',0755,true);
        $this->app->instance('path.public',$temporary);
        try {
        $files=[
            'image'=>\Illuminate\Http\UploadedFile::fake()->image('example.png'),
            'video'=>\Illuminate\Http\UploadedFile::fake()->create('lesson.mp4',2,'video/mp4'),
            'attachment'=>\Illuminate\Http\UploadedFile::fake()->create('notes.pdf',2,'application/pdf'),
        ];
        foreach($files as $kind=>$file){
            $response=$this->postJson('/admin/course-editor-upload',['kind'=>$kind,'file'=>$file])->assertOk()->assertJsonStructure(['url','name']);
            $path=public_path('assets/uploads/'.basename(parse_url($response->json('url'),PHP_URL_PATH)));
            try{$this->assertFileExists($path);$this->assertSame($file->getClientOriginalName(),$response->json('name'));}
            finally{if(is_resource($file->tempFile))fclose($file->tempFile);if(is_file($path))unlink($path);}
        }
        $this->postJson('/admin/course-editor-upload',['kind'=>['image']])->assertUnprocessable();
        $this->postJson('/admin/course-editor-upload',['kind'=>'attachment','file'=>\Illuminate\Http\UploadedFile::fake()->create('bad.html',1,'text/html')])->assertUnprocessable();
        $this->postJson('/admin/course-editor-upload',['kind'=>'image','file'=>\Illuminate\Http\UploadedFile::fake()->create('bad.php',1,'text/plain')])->assertUnprocessable();
        $user=auth()->user();$user->roles()->first()->update(['permissions'=>['courses.view']]);$user->unsetRelation('roles');
        $this->postJson('/admin/course-editor-upload',['kind'=>'image'])->assertForbidden();
        } finally {
            $this->app->instance('path.public',$originalPublic);
            $resolved=realpath($temporary);
            $testRoot=realpath(storage_path('framework/testing'));
            if($resolved&&$testRoot&&str_starts_with($resolved,$testRoot.DIRECTORY_SEPARATOR)) \Illuminate\Support\Facades\File::deleteDirectory($resolved);
        }
    }
}

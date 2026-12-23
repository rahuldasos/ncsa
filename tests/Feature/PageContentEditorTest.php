<?php

namespace Tests\Feature;

use App\Models\{ContentEntry, Role, User};
use App\Services\Settings;
use Illuminate\Support\Facades\{Artisan, DB, Hash, URL};
use Tests\TestCase;

class PageContentEditorTest extends TestCase
{
    private User $editor;
    private ContentEntry $page;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        Settings::clear();
        $role=Role::create(['name'=>'Page editor','slug'=>'page-editor','permissions'=>['pages.view','pages.add','pages.edit']]);
        $this->editor=User::create(['name'=>'Page editor','email'=>'page-editor@example.test','password'=>Hash::make('Password99'),'is_student'=>false,'is_active'=>true]);
        $this->editor->roles()->attach($role);
        $this->page=ContentEntry::create(['type'=>'page','title'=>'About us','slug'=>'about-us','status'=>'published','content'=>'<p>Existing page</p>'])->fresh();
        $this->actingAs($this->editor);
    }

    private function saveContent(string $content, ?string $mode='html', string $status='published')
    {
        $fields=['title'=>$this->page->title,'slug'=>$this->page->slug,'status'=>$status,'content'=>$content];
        if($mode!==null)$fields['content_mode']=$mode;
        return $this->patch('/admin/pages/'.$this->page->id,$fields);
    }

    public function test_pages_get_the_same_editor_and_legacy_pages_default_to_visual(): void
    {
        $this->assertSame('visual',$this->page->content_mode);
        $this->get('/admin/pages/create')->assertOk()->assertSee('data-course-mode-field',false)->assertSee('value="visual"',false);
        $this->get('/admin/pages/'.$this->page->id.'/edit')->assertOk()->assertSee('data-course-upload',false);
        $response=$this->get('/admin/course-editor-frame')->assertOk();
        $this->assertStringContainsString("script-src 'none'",$response->headers->get('Content-Security-Policy'));
        $this->get('/about-us')->assertOk()->assertSee('Existing page')->assertDontSee('data-course-html-frame',false);
        $this->get('/pages/'.$this->page->id.'/html-content')->assertNotFound();
    }

    public function test_custom_html_is_preserved_and_rendered_in_an_isolated_frame(): void
    {
        $html="\n<!doctype html><html><head><style>body{background:#123456}h2{color:orange}</style></head><body><section class=\"custom-page\"><h2>Custom page</h2><script>console.log('page')</script></section></body></html>\n";
        $this->saveContent($html)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($html,$this->page->fresh()->content);
        $this->assertSame('html',$this->page->fresh()->content_mode);
        $this->get('/admin/pages/'.$this->page->id.'/edit')->assertOk()->assertSee('value="html"',false);
        $this->get('/admin/pages/'.$this->page->id)->assertOk()->assertSee('data-course-html-frame',false)->assertDontSee('<style>body{background:#123456}',false);
        $this->get('/about-us')->assertOk()->assertSee('data-course-html-frame',false)->assertDontSee('<style>body{background:#123456}',false);
        $this->get('/pages/about-us')->assertStatus(301)->assertRedirect('/about-us');
        $response=$this->get('/pages/'.$this->page->id.'/html-content')->assertOk()->assertSee('<style>body{background:#123456}',false)->assertSee('<script>console.log',false);
        $this->assertStringContainsString('sandbox allow-scripts',$response->headers->get('Content-Security-Policy'));
        // Older clients that omit the mode keep the saved HTML mode.
        $this->saveContent($html,null)->assertSessionHasNoErrors();
        $this->assertSame($html,$this->page->fresh()->content);
    }

    public function test_visual_pages_keep_formatting_and_still_sanitize_unsafe_html(): void
    {
        $html='<h2>Visual page</h2><p style="text-align:center"><span style="font-size:24px;color:#123456">Styled text</span></p><span data-course-equation="x^2">x^2</span><script>alert(1)</script><img src="https://example.com/image.png" onerror="alert(1)">';
        $this->saveContent($html,'visual')->assertRedirect()->assertSessionHasNoErrors();
        $saved=$this->page->fresh();
        $this->assertSame('visual',$saved->content_mode);
        $this->assertStringContainsString('font-size:24px',$saved->content);
        $this->assertStringContainsString('data-course-equation="x^2"',$saved->content);
        $this->assertStringNotContainsString('<script',$saved->content);
        $this->assertStringNotContainsString('onerror',$saved->content);
        $this->get('/about-us')->assertOk()->assertSee('Visual page')->assertSee('course-content.js',false)->assertDontSee('data-course-html-frame',false);
        $this->get('/admin/pages/'.$this->page->id)->assertOk()->assertSee('font-size:24px',false);
        $this->saveContent('<p>Invalid</p>','invalid')->assertSessionHasErrors('content_mode');
        $this->assertSame($saved->content,$this->page->fresh()->content);
    }

    public function test_drafts_are_private_and_non_page_entries_cannot_use_the_html_endpoint(): void
    {
        $this->saveContent('<style>body{color:red}</style><p>Draft page</p>','html','draft')->assertSessionHasNoErrors();
        $url='/pages/'.$this->page->id.'/html-content';
        $this->get($url)->assertOk();
        $notice=ContentEntry::create(['type'=>'notice','title'=>'Notice','slug'=>'notice','status'=>'published','content_mode'=>'html','content'=>'<p>Notice</p>']);
        $this->get('/pages/'.$notice->id.'/html-content')->assertNotFound();
        $this->editor->roles()->first()->update(['permissions'=>['courses.view']]);
        $this->editor->unsetRelation('roles');
        $this->get($url)->assertNotFound();
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->get('/about-us')->assertNotFound();
        $this->page->refresh()->update(['status'=>'published']);
        $this->get($url)->assertOk();
    }

    public function test_only_page_writers_can_open_the_editor_frame_or_upload_assets(): void
    {
        $this->postJson('/admin/course-editor-upload',['kind'=>'image'])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->get('/admin/courses/create')->assertForbidden();
        $this->editor->roles()->first()->update(['permissions'=>['pages.view']]);
        $this->editor->unsetRelation('roles');
        $this->get('/admin/course-editor-frame')->assertForbidden();
        $this->postJson('/admin/course-editor-upload',['kind'=>'image'])->assertForbidden();
        $this->saveContent('<p>Denied</p>')->assertForbidden();
    }

    public function test_other_content_modules_keep_their_existing_editor_and_sanitization(): void
    {
        $this->editor->roles()->first()->update(['permissions'=>['content.manage']]);
        $this->editor->unsetRelation('roles');
        $this->get('/admin/notices/create')->assertOk()->assertDontSee('data-course-mode-field',false);
        $this->post('/admin/notices',['title'=>'Notice','slug'=>'notice','status'=>'published','content_mode'=>'html','content'=>'<style>body{color:red}</style><p>Notice</p><script>alert(1)</script>'])->assertRedirect()->assertSessionHasNoErrors();
        $notice=ContentEntry::where('type','notice')->firstOrFail();
        $this->assertSame('visual',$notice->content_mode);
        $this->assertStringNotContainsString('<style',$notice->content);
        $this->assertStringNotContainsString('<script',$notice->content);
    }
}

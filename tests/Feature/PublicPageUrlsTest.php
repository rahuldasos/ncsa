<?php

namespace Tests\Feature;

use App\Models\{ContentEntry, Role, User};
use App\Services\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicPageUrlsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        URL::forceRootUrl('http://localhost');
        Settings::clear();
    }

    private function page(string $slug, string $status = 'published'): ContentEntry
    {
        return ContentEntry::create([
            'type'=>'page', 'title'=>'Our Trust', 'slug'=>$slug,
            'status'=>$status, 'content'=>'<p>Trust page body</p>',
        ]);
    }

    private function editor(): void
    {
        $user = User::factory()->create(['is_student'=>false, 'is_active'=>true]);
        $role = Role::create(['name'=>'Page editor', 'slug'=>'page-editor', 'permissions'=>['pages.view','pages.add','pages.edit']]);
        $user->roles()->attach($role);
        $this->actingAs($user);
    }

    public function test_published_pages_use_root_urls_and_legacy_urls_redirect_with_query_parameters(): void
    {
        $this->page('our-trust');
        $this->get('/our-trust')->assertOk()->assertSee('Trust page body')
            ->assertSee('<link rel="canonical" href="http://localhost/our-trust">', false);
        $this->get('/pages/our-trust?source=about')->assertStatus(301)->assertRedirect('/our-trust?source=about');
        $this->assertSame('http://localhost/our-trust', route('public.page', 'our-trust'));
    }

    public function test_draft_missing_and_non_page_entries_remain_unavailable(): void
    {
        $this->page('private-trust', 'draft');
        ContentEntry::create(['type'=>'notice', 'title'=>'Not a page', 'slug'=>'notice-only', 'status'=>'published']);
        foreach (['private-trust','unknown-trust','notice-only'] as $slug) {
            $this->get('/'.$slug)->assertNotFound();
            $this->get('/pages/'.$slug)->assertNotFound();
        }
    }

    public function test_sitemap_lists_only_the_canonical_page_urls(): void
    {
        $this->page('our-trust');
        $this->page('about-us');
        $this->page('unpublished-trust', 'draft');
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<loc>http://localhost/our-trust</loc>', false)
            ->assertSee('<loc>http://localhost/about-us</loc>', false)
            ->assertDontSee('/pages/our-trust')->assertDontSee('unpublished-trust');
        $this->get('/pages/about-us')->assertStatus(301)->assertRedirect('/about-us');
    }

    public function test_application_routes_keep_priority_and_legacy_reserved_pages_stay_reachable(): void
    {
        $page = $this->page('login');
        $this->get('/login')->assertOk()->assertSee('Continue your journey.')->assertDontSee('Trust page body');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/pages/login')->assertOk()->assertSee('Trust page body');
        $this->editor();
        $this->patch('/admin/pages/'.$page->id, ['title'=>'Edited legacy page','slug'=>'login','status'=>'published'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/pages/login')->assertOk()->assertSee('Edited legacy page');
    }

    public function test_new_page_slugs_cannot_claim_application_or_private_paths(): void
    {
        $this->editor();
        foreach (['login','student','admin','courses','pages','assets','sample-certificate','database','tools'] as $slug) {
            $this->post('/admin/pages', ['title'=>'Reserved page','slug'=>$slug,'status'=>'published'])
                ->assertSessionHasErrors('slug');
            $this->assertDatabaseMissing('content_entries', ['type'=>'page','slug'=>$slug]);
        }
        $this->post('/admin/pages', ['title'=>'Login','status'=>'published'])->assertSessionHasErrors('slug');
    }

    public function test_page_rename_redirects_root_and_prefixed_history_directly_to_latest_slug(): void
    {
        $page = $this->page('our-trust');
        Settings::set('public_slug_redirects', ['pages/older-trust'=>'pages/our-trust']);
        $this->editor();
        foreach (['trust-profile','trust-overview'] as $slug) {
            $this->patch('/admin/pages/'.$page->id, ['title'=>'Trust profile','slug'=>$slug,'status'=>'published'])
                ->assertSessionHasNoErrors()->assertRedirect();
        }
        foreach (['our-trust','pages/our-trust','trust-profile','pages/trust-profile','pages/older-trust'] as $oldPath) {
            $this->get('/'.$oldPath)->assertStatus(301)->assertRedirect('/trust-overview');
        }
        $this->get('/trust-overview')->assertOk()->assertSee('Trust profile');
    }

    public function test_reusing_a_previous_slug_does_not_redirect_away_from_the_new_page(): void
    {
        $page = $this->page('our-trust');
        $this->editor();
        $this->patch('/admin/pages/'.$page->id, ['title'=>'Former trust','slug'=>'former-trust','status'=>'published'])
            ->assertSessionHasNoErrors();
        $this->post('/admin/pages', ['title'=>'New trust','slug'=>'our-trust','status'=>'published','content'=>'<p>New trust body</p>'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/our-trust')->assertOk()->assertSee('New trust body');
        $this->get('/pages/our-trust')->assertStatus(301)->assertRedirect('/our-trust');
    }

    public function test_existing_prefixed_redirect_targets_are_normalized_without_a_redirect_loop(): void
    {
        $this->page('our-trust');
        Settings::set('public_slug_redirects', ['pages/old-trust'=>'pages/our-trust', 'our-trust'=>'pages/our-trust']);
        $this->get('/pages/old-trust')->assertStatus(301)->assertRedirect('/our-trust');
        $this->get('/our-trust')->assertOk();
    }

    public function test_page_urls_preserve_a_subdirectory_installation(): void
    {
        $this->page('our-trust');
        URL::forceRootUrl('https://academy.example/ncsa');
        $this->withServerVariables(['SCRIPT_NAME'=>'/ncsa/index.php', 'PHP_SELF'=>'/ncsa/index.php', 'SCRIPT_FILENAME'=>base_path('index.php')]);
        $this->get('https://academy.example/ncsa/pages/our-trust')->assertStatus(301)->assertRedirect('https://academy.example/ncsa/our-trust');
    }
}

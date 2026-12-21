<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\{Category, ContentEntry, Course, Enrollment, Role, User};
use App\Services\Settings;
use App\Support\Permissions;
use Illuminate\Support\Facades\{Artisan, DB, Hash};
use Tests\TestCase;

class GranularPermissionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite', 'database.connections.sqlite.database'=>':memory:', 'session.driver'=>'array', 'cache.default'=>'array', 'app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force'=>true]);
        Settings::clear();
    }

    private function staff(array $permissions): User
    {
        $role = Role::create(['name'=>'Operator', 'slug'=>uniqid('operator-'), 'permissions'=>$permissions]);
        $user = User::create(['name'=>'Operator', 'email'=>uniqid().'@example.test', 'password'=>Hash::make('Password99'), 'is_student'=>false, 'is_active'=>true]);
        $user->roles()->attach($role);
        return $user;
    }

    public static function menus(): array
    {
        $cases = [];
        foreach (Permissions::modules() as $modules) foreach ($modules as $module=>[$label,$actions]) {
            $path = str_replace('settings.', 'settings/', $module);
            if (in_array($module, ['daily-operations','form-leads'])) $path = 'leads/'.$path;
            $cases[$module] = [$module, $path];
        }
        return $cases;
    }

    /** @dataProvider menus */
    public function test_each_menu_opens_with_its_own_view_permission(string $module, string $path): void
    {
        $this->actingAs($this->staff([$module.'.view']))->get('/admin/'.$path)->assertOk();
    }

    public function test_view_only_cannot_write_any_generic_resource_or_open_its_editors(): void
    {
        $grants = array_map(fn($module)=>$module.'.view', array_keys(AdminController::resourcePaths()));
        $this->actingAs($this->staff($grants));
        foreach (AdminController::resourcePaths() as $module=>$path) {
            $this->get('/admin/'.$path.'/create')->assertForbidden();
            $this->get('/admin/'.$path.'/999/edit')->assertForbidden();
            $this->post('/admin/'.$path, [])->assertForbidden();
            $this->patch('/admin/'.$path.'/999', [])->assertForbidden();
            $this->delete('/admin/'.$path.'/999')->assertForbidden();
        }
        $this->patch('/admin/students/999/status', ['action'=>'suspend'])->assertForbidden();
        $this->patch('/admin/enrollments/999/status', ['action'=>'block'])->assertForbidden();
    }

    public function test_page_actions_are_independent_and_buttons_follow_permissions(): void
    {
        $user = $this->staff(['pages.view','pages.add']);
        $this->actingAs($user)->post('/admin/pages', ['title'=>'Permission test', 'slug'=>'permission-test', 'status'=>'draft', 'content'=>'<p>Details</p>'])->assertRedirect();
        $page = ContentEntry::where('slug','permission-test')->firstOrFail();
        $this->get('/admin/pages')->assertOk()->assertSee('Add page')->assertDontSee('>Edit</a>',false)->assertDontSee('>Archive</button>',false)->assertDontSee('href="http://localhost/admin/courses"',false);
        $this->get('/admin/pages/'.$page->id)->assertOk()->assertDontSee('Edit record');
        $this->patch('/admin/pages/'.$page->id, ['title'=>'Changed'])->assertForbidden();
        $this->delete('/admin/pages/'.$page->id)->assertForbidden();
        $this->get('/admin/courses')->assertForbidden();
        $role = $user->roles->first();
        $role->update(['permissions'=>['pages.view','pages.edit']]);
        $user->unsetRelation('roles');
        $this->patch('/admin/pages/'.$page->id, ['title'=>'Changed','slug'=>'permission-test','status'=>'published','content'=>'<p>Updated</p>'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Changed', $page->fresh()->title);
        $this->post('/admin/pages', [])->assertForbidden();
        $this->delete('/admin/pages/'.$page->id)->assertForbidden();
        $role->update(['permissions'=>['pages.view','pages.delete']]);
        $user->unsetRelation('roles');
        $this->delete('/admin/pages/'.$page->id)->assertRedirect();
        $this->assertDatabaseMissing('content_entries',['id'=>$page->id]);
        $this->patch('/admin/pages/'.$page->id, [])->assertForbidden();
    }

    public function test_role_matrix_saves_fine_permissions_and_replaces_old_broad_grants(): void
    {
        $operator = $this->staff(['roles.view','roles.edit']);
        $role = Role::create(['name'=>'Editor', 'slug'=>'editor', 'permissions'=>['content.manage']]);
        $response = $this->actingAs($operator)->get('/admin/roles/'.$role->id.'/edit')->assertOk()->assertSee('Select all permissions');
        foreach (Permissions::keys() as $key) $response->assertSee('value="'.$key.'"',false);
        $this->patch('/admin/roles/'.$role->id, ['name'=>'Editor','slug'=>'editor','permissions'=>['pages.view','pages.edit','settings.contact.view']])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['pages.view','pages.edit','settings.contact.view'],$role->fresh()->permissions);
        $this->patch('/admin/roles/'.$role->id, ['name'=>'Editor','slug'=>'editor','permissions'=>['unknown.edit']])->assertSessionHasErrors('permissions.0');
        $this->patch('/admin/roles/'.$role->id, ['name'=>'Editor','slug'=>'editor'])->assertRedirect();
        $this->assertSame([],$role->fresh()->permissions);
    }

    public function test_special_menus_keep_view_separate_from_writes(): void
    {
        $user = $this->staff(['settings.contact.view','document-templates.view','media.view','daily-operations.view','form-leads.view','hardcopy-requests.view','payments.view']);
        $this->actingAs($user)->get('/admin/settings/contact')->assertOk()->assertDontSee('Save settings');
        $this->patch('/admin/settings/contact',['phone'=>'123'])->assertForbidden();
        $this->get('/admin/settings/razorpay')->assertForbidden();
        $this->post('/admin/settings/mail/test')->assertForbidden();
        $this->patch('/admin/document-templates/certificate',[])->assertForbidden();
        $this->get('/admin/media')->assertOk()->assertDontSee('Upload image');
        $this->post('/admin/media',[])->assertForbidden();
        $this->get('/admin/leads/daily-operations/create')->assertForbidden();
        $this->post('/admin/leads/daily-operations',[])->assertForbidden();
        $this->assertFalse($user->canAccess('payments.add'));
        $this->assertFalse($user->canAccess('payments.edit'));
        $this->assertFalse($user->canAccess('documents.view'));
    }

    public function test_payment_writes_require_the_corresponding_action_permission(): void
    {
        $student = User::create(['name'=>'Student','email'=>'student@example.test','password'=>Hash::make('Password99'),'is_student'=>true,'is_active'=>true]);
        $category = Category::create(['name'=>'Skills','slug'=>'skills']);
        $course = Course::create(['category_id'=>$category->id,'name'=>'Office skills','slug'=>'office-skills','code'=>'TEST']);
        $enrollment = Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'N1234567890','country'=>'IN','currency'=>'INR','amount'=>1000,'status'=>'pending','course_snapshot'=>['subjects'=>[]]]);
        $user = $this->staff(['enrollments.view','enrollments.edit','payments.view']);
        $this->actingAs($user)->get('/admin/enrollments/'.$enrollment->id.'/edit')->assertOk()
            ->assertDontSee('name="new_payment[status]"',false)->assertDontSee('id="payments"',false);
        $this->patch('/admin/enrollments/'.$enrollment->id,['new_payment'=>['status'=>'partial','amount'=>100]])->assertForbidden();
        $this->patch('/admin/enrollments/'.$enrollment->id,['payments'=>[1=>['status'=>'captured']]])->assertForbidden();
        $role = $user->roles->first();
        $role->update(['permissions'=>['enrollments.view','enrollments.edit','payments.add']]);
        $user->unsetRelation('roles');
        $this->patch('/admin/enrollments/'.$enrollment->id,['payments'=>[1=>['status'=>'captured']]])->assertForbidden();
        $role->update(['permissions'=>['enrollments.view','enrollments.edit','payments.edit']]);
        $user->unsetRelation('roles');
        $this->patch('/admin/enrollments/'.$enrollment->id,['new_payment'=>['status'=>'partial','amount'=>100]])->assertForbidden();
        $this->assertSame(0, $enrollment->payments()->count());
    }

    public function test_all_legacy_and_multiple_role_grants_are_respected(): void
    {
        $user = $this->staff(['courses.all']);
        foreach (['view','add','edit','delete'] as $action) $this->assertTrue($user->canAccess('courses.'.$action));
        $this->assertFalse($user->canAccess('subjects.view'));
        $legacy = Role::create(['name'=>'Legacy','slug'=>'legacy','permissions'=>['courses.manage','content.manage','settings.manage']]);
        $user->roles()->attach($legacy);
        $user->unsetRelation('roles');
        foreach (['subjects.add','course-categories.delete','hero-slides.edit','media.add','settings.mail.edit','mail-deliveries.edit'] as $key) $this->assertTrue($user->canAccess($key),$key);
        $super = Role::create(['name'=>'Super','slug'=>'super-admin','permissions'=>[]]);
        $user->roles()->sync([$super->id]);
        $user->unsetRelation('roles');
        foreach (Permissions::keys() as $key) $this->assertTrue($user->canAccess($key),$key);
    }

    public function test_role_form_saves_granular_permissions_and_can_remove_legacy_access(): void
    {
        $manager = $this->staff(['roles.view','roles.add','roles.edit']);
        $this->actingAs($manager)->get('/admin/roles/create')->assertOk()
            ->assertSee('Module / menu')->assertSee('Select all permissions')
            ->assertSee('value="subjects.delete"',false)->assertSee('value="settings.razorpay.edit"',false);
        $this->post('/admin/roles', ['name'=>'Scoped staff','slug'=>'scoped-staff','permissions'=>['courses.view','subjects.view','subjects.add','settings.contact.view']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $role = Role::where('slug','scoped-staff')->firstOrFail();
        $this->assertSame(['courses.view','subjects.view','subjects.add','settings.contact.view'], $role->permissions);
        $role->update(['permissions'=>['courses.manage']]);
        $this->get('/admin/roles/'.$role->id.'/edit')->assertOk()->assertSee('value="subjects.delete"',false);
        $this->patch('/admin/roles/'.$role->id, ['name'=>'Scoped staff','slug'=>'scoped-staff','permissions'=>['courses.view']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['courses.view'], $role->fresh()->permissions);
        $this->patch('/admin/roles/'.$role->id, ['name'=>'Scoped staff','slug'=>'scoped-staff','permissions_present'=>1])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([], $role->fresh()->permissions);
    }
}

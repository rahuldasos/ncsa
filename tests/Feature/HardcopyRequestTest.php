<?php

namespace Tests\Feature;

use App\Models\{Category, Course, Enrollment, ExamAttempt, HardcopyRequest, Payment, Role, Subject, User};
use App\Services\{DocumentService, Settings};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Artisan, DB, Storage};
use Tests\TestCase;

class HardcopyRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
            'app.url' => 'http://localhost',
        ]);
        $this->app['url']->forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate', ['--force' => true]);
        Settings::clear();
        Storage::fake('local');
    }

    public function test_student_requests_originals_and_tracks_dispatch(): void
    {
        [$student, $enrollment] = $this->issuedEnrollment();
        $page = route('student.hardcopy.show', $enrollment);
        $address = $this->address() + ['landmark' => 'Near the library'];

        $this->actingAs($student)->get($page)->assertOk()->assertSee('Profile address')->assertSee('India (+91)')
            ->assertSee('value="9876543210"', false)->assertSee('Photo for your original marksheet');
        $this->from($page)->post($page, array_replace($address, ['postal_code' => '']))->assertSessionHasErrors('postal_code');
        $this->from($page)->post($page, array_replace($address, ['calling_country' => 'XX']))->assertSessionHasErrors('calling_country');
        $this->from($page)->post($page, $address)->assertSessionHasErrors('photo');
        $this->post($page, $address + ['photo' => UploadedFile::fake()->image('student.png', 90, 120)])->assertRedirect($page);
        $this->post($page, array_replace($address, ['address' => 'Duplicate address']))->assertRedirect($page);
        $this->assertDatabaseCount('hardcopy_requests', 1);
        $hardcopy = HardcopyRequest::forEnrollment($enrollment);
        $this->assertSame('Delivery address', $hardcopy->delivery_address['address']);
        $this->assertSame('+447700900123', $hardcopy->delivery_address['mobile']);
        $this->assertSame('Profile address', $student->fresh()->profile['address']);
        $this->assertEqualsCanonicalizing(['marksheet', 'certificate'], $hardcopy->document_types);
        Storage::disk('local')->assertExists($hardcopy->photo_path);

        $address['address'] = 'Updated delivery address';
        $this->from($page)->patch($page, $address + ['photo' => UploadedFile::fake()->image('replacement.png', 90, 120)])
            ->assertSessionHasErrors('photo');
        $this->assertSame($hardcopy->photo_path, $hardcopy->fresh()->photo_path);
        $this->patch($page, $address)->assertRedirect($page);
        $adminPage = route('admin.hardcopy.review', $hardcopy);
        $this->get($adminPage)->assertForbidden();
        $admin = $this->documentAdmin();
        $this->actingAs($admin)->get($adminPage)->assertOk()
            ->assertSee('Updated delivery address')->assertSee('Near the library')->assertSee('+447700900123')
            ->assertSee('Download original certificate')->assertSee('Processed');
        $this->patch($adminPage, ['status' => 'processing'])->assertRedirect($adminPage);
        $this->actingAs($student)->get($page)->assertOk()->assertSee('Processed')->assertSee('Your delivery address is locked.');
        $this->patch($page, array_replace($address, ['address' => 'Too late to change']))->assertForbidden();
        $this->assertSame('Updated delivery address', $hardcopy->fresh()->delivery_address['address']);
        $this->actingAs($admin);
        $this->patch($adminPage, ['status' => 'dispatched', 'courier' => 'Courier', 'tracking_number' => 'TRACK-123'])->assertRedirect($adminPage);
        $this->patch($adminPage, ['status' => 'delivered'])->assertRedirect($adminPage);
        $this->assertCount(2, $hardcopy->fresh()->dispatched_document_ids);

        $this->actingAs($student)->get($page)->assertOk()->assertSee('Delivered')->assertSee('TRACK-123')->assertSee('Near the library');
        $this->patch($page, $address)->assertForbidden();
    }

    public function test_ineligible_enrollments_cannot_request_or_dispatch_originals(): void
    {
        [$student, $enrollment, $payment] = $this->issuedEnrollment();
        $page = route('student.hardcopy.show', $enrollment);
        $payment->update(['amount' => 50]);
        $this->actingAs($student)->post($page, $this->address())->assertForbidden();
        $payment->update(['amount' => 100]);
        $this->post($page, $this->address() + ['photo' => UploadedFile::fake()->image('student.jpg', 90, 120)])->assertRedirect($page);
        $hardcopy = HardcopyRequest::forEnrollment($enrollment);

        $other = User::factory()->create(['is_student' => true, 'is_active' => true]);
        $this->actingAs($other)->get($page)->assertForbidden();
        $this->patch($page, $this->address())->assertForbidden();
        $adminPage = route('admin.hardcopy.review', $hardcopy);
        $this->actingAs($this->documentAdmin())->patch($adminPage, ['status' => 'processing'])->assertRedirect($adminPage);
        $payment->update(['status' => 'refunded']);
        $this->from($adminPage)->patch($adminPage, ['status' => 'dispatched'])->assertSessionHasErrors('status');
        $payment->update(['status' => 'captured']);
        $enrollment->update(['user_id' => $other->id]);
        $this->from($adminPage)->patch($adminPage, ['status' => 'dispatched'])->assertSessionHasErrors('status');
        $this->assertSame('processing', $hardcopy->fresh()->status);
        $this->assertNull(HardcopyRequest::forEnrollment($enrollment));
    }

    private function issuedEnrollment(): array
    {
        $student = User::factory()->create([
            'is_student' => true, 'is_active' => true, 'mobile' => '+919876543210',
            'profile' => ['address' => 'Profile address', 'country' => 'IN'],
        ]);
        $category = Category::create(['name' => 'Skills', 'slug' => 'skills']);
        $course = Course::create(['category_id' => $category->id, 'name' => 'Office Skills', 'slug' => 'office-skills', 'code' => 'NCSA-OS']);
        $subject = Subject::create(['course_id' => $course->id, 'title' => 'Foundations', 'slug' => 'foundations']);
        $enrollment = Enrollment::create([
            'user_id' => $student->id, 'course_id' => $course->id, 'registration_number' => 'NCSA-HARDCOPY',
            'status' => 'completed', 'amount' => 100, 'currency' => 'INR', 'country' => 'IN',
            'course_snapshot' => ['name' => $course->name, 'subjects' => [['id' => $subject->id, 'title' => $subject->title, 'questions' => [['marks' => 10]]]]],
        ]);
        $payment = Payment::create(['enrollment_id' => $enrollment->id, 'user_id' => $student->id, 'amount' => 100, 'currency' => 'INR', 'status' => 'captured']);
        ExamAttempt::create([
            'enrollment_id' => $enrollment->id, 'subject_id' => $subject->id, 'status' => 'submitted',
            'question_snapshot' => [], 'obtained_marks' => 10, 'total_marks' => 10,
        ]);
        app(DocumentService::class)->regenerate($enrollment);
        return [$student, $enrollment, $payment];
    }

    private function documentAdmin(): User
    {
        $user = User::factory()->create(['is_student' => false, 'is_active' => true]);
        $role = Role::create(['name' => 'Document staff', 'slug' => 'document-staff', 'permissions' => ['documents.manage']]);
        $user->roles()->attach($role);
        return $user;
    }

    private function address(): array
    {
        return ['recipient' => 'Student Name', 'address' => 'Delivery address', 'district' => 'Malda', 'state' => 'West Bengal',
            'postal_code' => '732101', 'country' => 'IN', 'calling_country' => 'GB', 'mobile' => '7700900123'];
    }
}

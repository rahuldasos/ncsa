<?php

namespace Tests\Feature;

use App\Models\{User,Category,Course,Enrollment,MailDelivery};
use App\Services\{EnrollmentService,Settings};
use App\Support\CallingCodes;
use Illuminate\Support\Facades\{Artisan,Crypt,DB,Hash};
use Tests\TestCase;

class CallingCodeUsernameTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');DB::purge('sqlite');Artisan::call('migrate',['--force'=>true]);Settings::clear();
    }

    private function student(string $mobile,array $profile=[]): User
    {
        return User::create(['name'=>'Student','email'=>uniqid().'@example.test','mobile'=>$mobile,'password'=>Hash::make('Password99'),'is_student'=>true,'is_active'=>true,'must_change_password'=>false,'profile'=>$profile]);
    }

    public function test_phone_dropdown_has_flags_country_names_and_shared_dial_codes(): void
    {
        $this->get('/student')->assertOk()->assertSee('name="calling_country"',false)->assertSee('data-dial-code="91"',false)->assertSee('assets/flags/in.svg')->assertSee('India (+91)')->assertSee('Canada (+1)')->assertSee('United States (+1)')->assertSee('Your username is this number without the calling code.');
        $this->assertSame('62',CallingCodes::all()['ID']['code']);$this->assertFileExists(public_path('assets/flags/id.svg'));
    }

    /** @dataProvider nationalLogins */
    public function test_students_can_log_in_without_the_country_calling_code(string $mobile,array $profile,string $username): void
    {
        $student=$this->student($mobile,$profile);$this->assertSame($username,$student->username);
        $this->post('/login',['login'=>$username,'password'=>'Password99'])->assertSessionHasNoErrors()->assertRedirect('student/dashboard');$this->assertAuthenticatedAs($student);
    }

    public static function nationalLogins(): array
    {
        return [
            'India'=>['+919876543210',['country_code'=>'91'],'9876543210'],
            'Indonesia'=>['+6281234567890',['country_code'=>'62'],'81234567890'],
            'United States ten digits'=>['+12025550123',['country_code'=>'1'],'2025550123'],
            'legacy Indian account'=>['+919876543210',[],'9876543210'],
            'legacy plain mobile'=>['9876543210',[],'9876543210'],
        ];
    }

    public function test_ambiguous_national_numbers_require_email_and_full_number_still_works(): void
    {
        $india=$this->student('+919876543210',['country_code'=>'91']);$this->student('+629876543210',['country_code'=>'62']);
        $this->post('/login',['login'=>'9876543210','password'=>'Password99'])->assertSessionHasErrors('login');$this->assertGuest();
        $this->post('/login',['login'=>$india->email,'password'=>'Password99'])->assertSessionHasNoErrors()->assertRedirect();$this->assertAuthenticatedAs($india);
        auth()->logout();$this->post('/login',['login'=>'+919876543210','password'=>'Password99'])->assertSessionHasNoErrors()->assertRedirect();$this->assertAuthenticatedAs($india);
    }

    public function test_registration_uses_selected_calling_country_but_issues_national_username(): void
    {
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);$course=Course::create(['category_id'=>$category->id,'name'=>'Computer Course','slug'=>'computer-course','code'=>'NCSA-PHONE','price_inr'=>1000,'price_usd'=>20]);
        $this->mock(EnrollmentService::class)->shouldReceive('create')->once()->andReturnUsing(fn($student,$selectedCourse,$country)=>Enrollment::create(['user_id'=>$student->id,'course_id'=>$selectedCourse->id,'registration_number'=>'NCSA-PHONE-TEST','status'=>'pending','currency'=>'USD','amount'=>20,'country'=>$country,'course_snapshot'=>[]]));
        $data=['course_id'=>$course->id,'name'=>'Indonesian Student','father_name'=>'Parent','mother_name'=>'Parent','gender'=>'Other','dob'=>'2000-01-01','country'=>'ID','calling_country'=>'ID','country_code'=>'91','mobile'=>'81234567890','email'=>'phone-student@example.test','address'=>'Test address','state'=>'Jakarta','terms'=>1];
        $this->post('/student',$data)->assertSessionHasNoErrors()->assertRedirect('student/registration-success');
        $student=User::firstOrFail();$this->assertSame('+6281234567890',$student->mobile);$this->assertSame('81234567890',$student->username);$this->assertSame('62',$student->profile['country_code']);$this->assertSame('Jakarta',$student->profile['state']);
        $credentials=json_decode(Crypt::decryptString(session('registration_credentials')),true);$this->assertSame('81234567890',$credentials['username']);
        $delivery=MailDelivery::firstOrFail();$payload=json_decode(Crypt::decryptString($delivery->payload),true);$this->assertSame('81234567890',$payload['username']);
        $this->get('/student/registration-success')->assertOk()->assertSee('<code>81234567890</code>',false)->assertDontSee('<code>+6281234567890</code>',false);
    }
}

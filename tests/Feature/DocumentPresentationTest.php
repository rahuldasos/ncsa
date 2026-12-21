<?php

namespace Tests\Feature;

use App\Models\{User,Category,Course,Enrollment,Document};
use App\Services\{AcademicService,DocumentService,Settings};
use Illuminate\Support\Facades\{Artisan,DB,Hash,Storage};
use Tests\TestCase;

class DocumentPresentationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array','app.url'=>'http://localhost']);
        \Illuminate\Support\Facades\URL::forceRootUrl('http://localhost');
        DB::purge('sqlite');
        Artisan::call('migrate',['--force'=>true]);
        Settings::clear();
        Storage::fake('local');
    }

    private function fixture(): array
    {
        $student=User::create(['name'=>'Current Student Name','email'=>'presentation@example.test','password'=>Hash::make('Password99'),'is_student'=>true,'is_active'=>true,'profile'=>['dob'=>'2001-05-12']]);
        $category=Category::create(['name'=>'Computing','slug'=>'computing']);
        $course=Course::create(['category_id'=>$category->id,'name'=>'Current Course Name','code'=>'PRESENTATION','slug'=>'presentation']);
        $enrollment=Enrollment::create(['user_id'=>$student->id,'course_id'=>$course->id,'registration_number'=>'NCSA-CURRENT-REG','status'=>'completed','amount'=>100,'currency'=>'INR','country'=>'IN','course_snapshot'=>['name'=>'Current Course Name','code'=>'PRESENTATION','subjects'=>[]]]);
        $enrollment->payments()->create(['user_id'=>$student->id,'amount'=>100,'currency'=>'INR','status'=>'captured','mode'=>'manual','is_manual'=>true]);
        $summary=['complete'=>true,'passed'=>true,'percentage'=>80,'obtained'=>80,'total'=>100,'pass_percentage'=>40,'subjects'=>[['id'=>1,'title'=>'Digital Skills','total'=>100,'obtained'=>80,'percentage'=>80,'passed'=>true,'submitted'=>true]],'submitted_count'=>1,'subject_count'=>1];
        $snapshot=['student_name'=>'Issued Student Name','father_name'=>'Issued Parent','registration_number'=>'NCSA-ISSUED-REG','course_name'=>'Issued Course Name','course_code'=>'ISSUED-COURSE','duration'=>'6 months','company_name'=>'National Council of Skill Academy','logo'=>null,'address'=>'','signature'=>null,'seal'=>null,'signatory'=>'Authorized Signatory','certificate_title'=>'CERTIFICATE','certificate_text'=>'has successfully completed the course','marksheet_footer'=>'','summary'=>$summary];
        return [$enrollment,$snapshot];
    }

    public function test_pdf_templates_keep_serial_marks_and_original_issue_details_without_version_or_instruction_text(): void
    {
        [$enrollment,$snapshot]=$this->fixture();
        foreach(['marksheet','certificate'] as $type){
            $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>$type,'serial'=>'NCSA-ISSUED-'.$type,'revision'=>4,'status'=>'current','issued_at'=>'2025-03-15 10:30:00','snapshot'=>$snapshot]);
            $html=view('pdf.'.$type,['document'=>$document,'data'=>$document->snapshot,'qr'=>''])->render();
            $this->assertStringContainsString('NCSA-ISSUED-'.$type,$html);
            $this->assertStringContainsString('Issued Student Name',$html);
            $this->assertStringContainsString('Issued Course Name',$html);
            $this->assertStringContainsString('15 March 2025',$html);
            $this->assertStringNotContainsString('Revision',$html);
            $this->assertStringNotContainsString('Minimum required:',$html);
            $this->assertStringNotContainsString('Verify using registration number and date of birth.',$html);
            if($type==='marksheet'){
                $this->assertStringContainsString('Digital Skills',$html);
                $this->assertStringContainsString('80.00',$html);
            }
        }
    }

    public function test_rendering_existing_documents_keeps_the_issued_snapshot_and_leaves_legacy_files_intact(): void
    {
        [$enrollment,$snapshot]=$this->fixture();
        foreach(['marksheet','certificate'] as $type){
            $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>$type,'serial'=>'NCSA-EXISTING-'.$type,'revision'=>4,'status'=>'current','issued_at'=>'2025-03-15 10:30:00','path'=>'documents/existing-'.$type.'.pdf','snapshot'=>$snapshot]);
            Storage::disk('local')->put($document->path,'Old presentation');
            $before=$document->fresh()->getAttributes();
            $this->assertStringStartsWith('%PDF-',app(DocumentService::class)->originalPdf($document));
            $this->assertSame($before,$document->fresh()->getAttributes());
            $this->assertSame($snapshot,$document->fresh()->snapshot);
            $this->assertSame('Old presentation',Storage::disk('local')->get($document->path));
        }
        $this->assertDatabaseCount('documents',2);
        $this->assertSame('completed',$enrollment->fresh()->status);
    }

    public function test_rendering_a_provisional_document_without_a_path_does_not_store_a_file(): void
    {
        [$enrollment,$snapshot]=$this->fixture();
        $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>'marksheet','serial'=>'NCSA-MISSING-PATH','revision'=>7,'status'=>'current','issued_at'=>'2025-03-15 10:30:00','snapshot'=>$snapshot]);
        $this->assertStringStartsWith('%PDF-',app(DocumentService::class)->provisionalPdf($document));
        $fresh=$document->fresh();
        $this->assertNull($fresh->path);
        $this->assertSame(7,(int)$fresh->revision);
        $this->assertSame('2025-03-15 10:30:00',$fresh->issued_at->format('Y-m-d H:i:s'));
        $this->assertSame($snapshot,$fresh->snapshot);
        $this->assertSame([],Storage::disk('local')->allFiles('documents'));
        $this->assertDatabaseCount('documents',1);
    }

    public function test_regenerate_still_creates_new_internal_versions_and_supersedes_previous_documents(): void
    {
        [$enrollment,$snapshot]=$this->fixture();
        foreach(['marksheet','certificate'] as $type) Document::create(['enrollment_id'=>$enrollment->id,'type'=>$type,'serial'=>'NCSA-ORIGINAL-'.$type,'revision'=>3,'status'=>'current','issued_at'=>'2025-03-15 10:30:00','snapshot'=>$snapshot]);
        $this->mock(AcademicService::class)->shouldReceive('summary')->once()->andReturn($snapshot['summary']);
        $created=app(DocumentService::class)->regenerate($enrollment);
        $this->assertCount(2,$created);
        foreach($created as $document){
            $this->assertSame(4,(int)$document->revision);
            $this->assertSame('Current Student Name',$document->snapshot['student_name']);
            $this->assertNull($document->path);
            $this->assertDatabaseHas('documents',['serial'=>'NCSA-ORIGINAL-'.$document->type,'revision'=>3,'status'=>'superseded']);
        }
        $this->assertSame([],Storage::disk('local')->allFiles('documents'));
        $this->assertDatabaseCount('documents',4);
    }

    public function test_public_verification_does_not_display_the_internal_version(): void
    {
        [$enrollment,$snapshot]=$this->fixture();
        $document=Document::create(['enrollment_id'=>$enrollment->id,'type'=>'certificate','serial'=>'NCSA-PUBLIC-SERIAL','revision'=>9,'status'=>'current','issued_at'=>'2025-03-15 10:30:00','snapshot'=>$snapshot]);
        $this->post('/verify/certificate',['registration_number'=>$enrollment->registration_number,'dob'=>'2001-05-12'])->assertOk()->assertSee($document->serial)->assertDontSee('Revision');
    }
}

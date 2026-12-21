<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Subject;
use App\Models\Question;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class AcademicDemoSeeder extends Seeder
{
    public function run()
    {
        $courses = Course::whereHas('category', function ($query) { $query->where('slug','computer'); })->orderBy('id')->limit(2)->get();
        $lessons = [
            ['title'=>'Computing Foundations', 'slug'=>'computing-foundations', 'content'=>'<h2>Computing foundations</h2><p>This demonstration learning unit introduces the parts of a computer and the habits that make digital work easier. It is sample material for testing the NCSA learning portal, not the complete approved syllabus of the catalogue programme.</p><h3>Hardware and software</h3><p>Hardware is the physical equipment, such as the keyboard, screen, memory and storage. Software is the set of instructions and applications that run on the equipment. The operating system manages hardware resources and provides a working environment for applications.</p><h3>Working with files</h3><p>Give files clear names, organize related documents in folders, and keep a separate backup. Save your work regularly. A backup is a second copy that helps recover information if the original is lost or damaged.</p><h3>Practice task</h3><p>Create a folder for your learning notes. Save a short document with a descriptive filename. Locate it again, and make a backup copy in a separate location.</p>', 'questions'=>[
                ['Which item is an example of computer hardware?',['A keyboard','A word processing application','An operating system','An email account'],0],
                ['What is the main role of an operating system?',['Print every file automatically','Manage resources and provide an environment for applications','Replace all backup copies','Store only photographs'],1],
                ['Why should important work be backed up?',['To remove all passwords','To make file names shorter','To help recover information if the original is lost','To prevent anyone from saving files'],2],
                ['Which is a useful file-management habit?',['Use the same name for every file','Keep files only in the recycle bin','Never save a document','Use clear file names and organized folders'],3],
            ]],
            ['title'=>'Digital Safety and Responsible Use', 'slug'=>'digital-safety', 'content'=>'<h2>Digital safety and responsible use</h2><p>This demonstration unit introduces practical account and data-protection habits. It is sample learning material for the NCSA portal.</p><h3>Protect your account</h3><p>Use a unique password for each important account. A password manager can help create and remember strong passwords. Keep passwords private and enable multi-factor authentication when it is available.</p><h3>Recognize suspicious messages</h3><p>Phishing messages try to trick a person into revealing information or opening a harmful link. Unexpected urgency, requests for passwords and unfamiliar destinations are reasons to pause. Verify a request through an official channel before responding.</p><h3>Work responsibly</h3><p>Install updates from trusted sources, lock shared devices when stepping away, and sign out after using a shared computer. Obtain permission before sharing another person’s information.</p><h3>Practice task</h3><p>Review an account’s recovery information and security settings. Identify an official support channel you could use to verify an unexpected request.</p>', 'questions'=>[
                ['Which password habit is safest?',['Use one password for every account','Share passwords with classmates','Use a unique password for each important account','Write passwords in public comments'],2],
                ['What is phishing?',['A method of organizing folders','A deceptive attempt to obtain information or cause a harmful action','A regular software backup','A type of monitor'],1],
                ['What should you do before responding to an unexpected password request?',['Send the password immediately','Ignore the destination address','Forward it to everyone','Verify the request through an official channel'],3],
                ['What is appropriate after using a shared computer?',['Sign out of your account','Leave all accounts open','Disable updates permanently','Publish private documents'],0],
            ]],
        ];
        foreach ($courses as $course) {
            $course->update(['is_demo'=>true,'enrollment_enabled'=>true,'price_inr'=>499,'price_usd'=>15,'pass_percentage'=>40]);
            foreach ($lessons as $index=>$lesson) {
                $path='subjects/demo-'.$course->id.'-'.$lesson['slug'].'.pdf';
                $subject=Subject::firstOrCreate(['course_id'=>$course->id,'slug'=>$lesson['slug']],['title'=>$lesson['title'],'content'=>$lesson['content'],'image'=>$course->image,'pdf_path'=>$path,'sort_order'=>$index+1,'is_published'=>true]);
                foreach ($lesson['questions'] as $qIndex=>$question) {
                    Question::firstOrCreate(['subject_id'=>$subject->id,'sort_order'=>$qIndex+1],['text'=>$question[0],'options'=>$question[1],'correct_option'=>$question[2],'marks'=>5]);
                }
                if (!Storage::disk('local')->exists($path)) {
                    $options=new Options(); $options->set('isRemoteEnabled',false); $options->set('isPhpEnabled',false); $options->set('defaultFont','DejaVu Sans');
                    $pdf=new Dompdf($options);
                    $pdf->loadHtml('<html><head><meta charset="utf-8"><style>@page{margin:45px}body{font-family:DejaVu Sans;font-size:11px;line-height:1.8;color:#23364d}header{border-bottom:3px solid #c5994a;padding-bottom:15px;color:#0b2347}h1{font-size:23px}h2{font-size:19px;color:#0b2347}h3{font-size:13px;color:#0b2347}footer{font-size:9px;color:#718096;margin-top:25px;border-top:1px solid #c5994a;padding-top:12px}</style></head><body><header><strong>NCSA · National Council of Skill Academy</strong><br>DEMONSTRATION LEARNING MATERIAL</header><p>'.e($course->name).'</p>'.$lesson['content'].'<footer>Original demonstration content. Your academy must review and approve the full curriculum before production admissions.</footer></body></html>');
                    $pdf->setPaper('A4');$pdf->render();Storage::disk('local')->put($path,$pdf->output());
                }
            }
        }
    }
}

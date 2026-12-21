<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use App\Models\ContentEntry;
use Illuminate\Database\Seeder;

class CatalogueSeeder extends Seeder
{
    public function run()
    {
        $dataset = json_decode(file_get_contents(database_path('data/catalogue.json')), true);
        $categories = [];
        foreach ($dataset['categories'] as $row) {
            $image = $this->imageFor($row['slug']);
            $categories[$row['slug']] = Category::firstOrCreate(['slug' => $row['slug']], [
                'name' => $row['name'], 'description' => 'Explore practical learning pathways in '.$row['name'].'. Compare course duration, entry requirements and available study resources before enrolling.',
                'image' => $image, 'sort_order' => $row['sort_order'], 'is_published' => true,
                'seo' => ['title' => $row['name'].' Courses | NCSA', 'description' => 'Explore '.$row['name'].' courses at National Council of Skill Academy.'],
            ]);
        }
        $featured = ['computer', 'paramedical', 'electrical', 'teacher-training', 'hotel-management', 'job-oriented'];
        $seen = [];
        foreach ($dataset['courses'] as $row) {
            $primary = $row['categories'][0];
            $isFeatured = in_array($primary, $featured) && !isset($seen[$primary]);
            if ($isFeatured) $seen[$primary] = true;
            $description = '<p>Build a focused foundation with <strong>'.e($row['name']).'</strong> at National Council of Skill Academy. This pathway brings together structured subject reading, guided learning resources and subject-level assessments.</p>'
                .'<h2>What you will explore</h2><p>Develop your understanding of essential concepts, workplace terminology and practical approaches in '.e($categories[$primary]->name).'. The approved subject list and learning materials will be available in your student portal when enrollment opens.</p>'
                .'<h2>Your learning journey</h2><ul><li>Review entry requirements and choose the course that fits your goals.</li><li>Complete registration and the applicable course payment.</li><li>Study the published subjects and read or download their learning PDFs.</li><li>Complete each subject assessment and access your consolidated result.</li></ul>'
                .'<h2>Before you enroll</h2><p>Confirm course availability, curriculum and suitability with admissions. A course listing does not itself confer a professional licence or guarantee employment. Any regulated occupation may have separate statutory qualification and registration requirements.</p>';
            $course = Course::firstOrCreate(['source_id' => $row['source_id']], [
                'id' => $row['id'], 'category_id' => $categories[$primary]->id,
                'name' => $row['name'], 'slug' => $row['slug'], 'code' => $row['code'],
                'image' => $this->imageFor($primary), 'content' => $description,
                'eligibility' => $row['eligibility'], 'duration' => $row['duration'],
                'price_inr' => $row['price_inr'], 'price_usd' => $row['price_usd'],
                'is_published' => true, 'enrollment_enabled' => false, 'is_demo' => false,
                'featured' => $isFeatured, 'pass_percentage' => 40, 'revision' => 1,
                'seo' => ['title' => $row['name'].' | NCSA', 'description' => 'Explore '. $row['name'].': duration, eligibility and learning information at National Council of Skill Academy.'],
            ]);
            $course->categories()->syncWithoutDetaching(array_map(function ($slug) use ($categories) { return $categories[$slug]->id; }, $row['categories']));
        }
        $pages = [
            'about-us' => ['About NCSA', 'Skills that help you move forward.', '<p>National Council of Skill Academy is a learning platform designed around a clear student journey: discover a course, enroll, study its subjects and demonstrate what you have learned.</p><h2>Learning with direction</h2><p>Our approach connects focused course information with an accessible student portal. Each published learning pathway brings together subject content, downloadable study PDFs and assessments.</p><h2>Clear information at every step</h2><p>Students can review course requirements before enrollment, follow their course status and access eligible results and documents from one account.</p>'],
            'mission-vision' => ['Our Mission & Vision', 'Make purposeful learning more accessible.', '<h2>Our mission</h2><p>Provide an organized and accessible environment for developing vocational knowledge and practical understanding, with clear learning resources and transparent assessments.</p><h2>Our vision</h2><p>Help learners take their next step with confidence through purposeful learning, responsible guidance and a simpler digital experience.</p><h2>Our values</h2><ul><li>Clarity in course information and student communication.</li><li>Respect for each learner and their personal information.</li><li>Consistency in assessment and record keeping.</li><li>Continuous improvement in learning resources.</li></ul>'],
            'facilities' => ['Learning Facilities', 'Resources for focused study.', '<p>Our digital learning facilities bring course information, subject reading, downloadable PDFs and assessments into one student portal.</p><h2>Within your portal</h2><ul><li>Course and subject overview.</li><li>In-portal PDF reading and downloads.</li><li>Subject examinations and consolidated results.</li><li>Eligible marksheet and certificate downloads.</li><li>Payment records and student profile.</li></ul><p>Contact admissions for current availability of any classroom or in-person facilities.</p>'],
            'international-student-support' => ['International Student Support', 'A connected learning experience, wherever you study.', '<p>Learners outside India can choose a course, register with their international mobile number and country information, and study through the online student portal.</p><h2>Before enrollment</h2><p>Check entry requirements, international USD pricing and the applicability of the course in your own country. Professional recognition or licensing depends on the relevant authorities.</p><h2>Academic and account support</h2><p>Contact our team for questions about course availability, learning resources, assessments and student documentation. Use an email address you can access so important account and result messages can reach you.</p>'],
            'privacy-policy' => ['Privacy Policy', 'How student and website information is handled.', '<p>We collect the account, contact, academic and payment-reference information needed to provide course enrollment, learning access, assessments and student records.</p><h2>Use of information</h2><p>Information is used to operate your account, deliver learning services, communicate important updates and protect the platform. Payment card data is processed by the payment provider; it is not stored by this application.</p><h2>Access and protection</h2><p>Personal files and academic documents require authorized access. Public document verification provides limited confirmation information without releasing original documents.</p><h2>Your requests</h2><p>Contact the academy to request corrections or discuss access and retention of your information. Records required for academic, financial or legal purposes may need to be retained.</p>'],
            'terms-and-conditions' => ['Terms & Conditions', 'Please review these terms before enrollment.', '<h2>Registration</h2><p>Provide accurate information and keep your account credentials private. Course availability, requirements and prices are shown before enrollment.</p><h2>Learning and assessment</h2><p>Learning access follows confirmed payment. Each subject permits one submitted examination. An unfinished examination restarts when you return or refresh the page. The marksheet becomes available after all required exams are submitted; the certificate requires passing every subject.</p><h2>Course suitability</h2><p>Review whether a course meets your personal or employment needs. Completion does not guarantee a job, professional registration or authorization to perform regulated work.</p><h2>Acceptable use</h2><p>Do not share accounts, distribute restricted learning materials or attempt unauthorized access to other records.</p>'],
            'refund-policy' => ['Refund & Cancellation Policy', 'Get clear guidance before you pay.', '<p>Before payment, review the course details, eligibility, currency and enrollment availability. Contact the academy if you need clarification.</p><h2>Cancellation requests</h2><p>Submit a request with your registration number and payment reference through the official contact channel. Applicable eligibility and processing terms will be confirmed by the academy.</p><p>This policy requires review and publication of the academy\'s approved refund rules before accepting live payments. No competitor refund terms have been adopted automatically.</p>'],
            'shipping-policy' => ['Shipping & Document Delivery', 'Digital academic documents in your portal.', '<p>Eligible marksheets and certificates are available as digital PDF downloads after your examinations are completed and the applicable passing requirements are met. Document notifications are sent to the email address associated with your account.</p><h2>Printed copies</h2><p>Contact the academy to confirm whether printed documents are offered, along with any charges, delivery areas and estimated dispatch times. Digital availability does not automatically include postal delivery.</p>'],
        ];
        foreach ($pages as $slug => $values) {
            ContentEntry::firstOrCreate(['type' => 'page', 'slug' => $slug], ['title' => $values[0], 'excerpt' => $values[1], 'content' => $values[2], 'status' => 'published', 'seo' => ['title' => $values[0].' | NCSA', 'description' => $values[1]]]);
        }
        ContentEntry::firstOrCreate(['type'=>'page','slug'=>'recognition'],['title'=>'Recognition & Certifications','excerpt'=>'Programme-specific recognition information.','content'=>'<p>The academy will publish its verified registration, affiliation and programme-specific recognition information here.</p>','status'=>'draft']);
        $faqs = [
            ['How do I enroll in a course?', 'Browse the catalogue, review a course and choose Enroll Now when enrollment is open. Create your student account or log in to your existing account, then complete payment.'],
            ['Can I study from outside India?', 'International learners can register with their country and mobile information. International course prices are displayed in USD where available.'],
            ['Where can I find my study materials?', 'Once enrolled, open your course in the student portal. Each published subject includes its reading content and a PDF that can be viewed or downloaded.'],
            ['How many times can I submit an exam?', 'Each subject allows one submitted attempt. Exams are untimed. Leaving or refreshing an unfinished subject examination restarts it without your previous selections.'],
            ['When will I receive my marksheet?', 'Your consolidated marksheet becomes available after every required subject examination has been submitted.'],
            ['What is the certificate pass requirement?', 'You must pass every subject. The default minimum is 40% per subject; your enrollment follows the pass rules recorded for that course.'],
            ['Can I pay after registering?', 'Yes. An unpaid enrollment remains Pending. You can return to the Fee Payment section of your student dashboard to pay later.'],
            ['Can someone verify my certificate?', 'Yes. The public verification page uses your course registration number and date of birth to confirm limited document information without exposing the original PDF.'],
            ['How do I contact student support?', 'Use the academy contact page for questions about enrollment, account access, learning resources or academic documents.'],
        ];
        foreach ($faqs as $i=>$faq) ContentEntry::firstOrCreate(['type'=>'faq','slug'=>'learning-question-'.($i+1)],['title'=>$faq[0],'content'=>'<p>'.e($faq[1]).'</p>','status'=>'published','sort_order'=>$i]);
        $heroSection = ContentEntry::firstOrCreate(['type'=>'homepage','slug'=>'hero'],['title'=>'Build Skills for a Brighter Future','excerpt'=>'Explore purposeful courses. Learn with clear resources. Take your next step with confidence.','image'=>'assets/images/hero.jpg','status'=>'published','data'=>['eyebrow'=>'YOUR NEXT CHAPTER STARTS HERE','button_text'=>'Explore Courses','button_url'=>'/courses']]);
        if (($heroSection->data['button_url'] ?? null) === 'courses') $heroSection->update(['data'=>array_merge($heroSection->data,['button_url'=>'/courses'])]);
        ContentEntry::firstOrCreate(['type'=>'homepage','slug'=>'introduction'],['title'=>'Helping students achieve their learning goals.','excerpt'=>'An organized learning experience, from choosing a course to reading your subjects and completing your assessments.','image'=>'assets/images/study.jpg','status'=>'published']);
        ContentEntry::firstOrCreate(['type'=>'homepage','slug'=>'practical'],['title'=>'Practical learning that delivers direction.','excerpt'=>'Build your understanding through structured course content, focused subjects and resources you can revisit.','image'=>'assets/images/classroom.jpg','status'=>'published']);
        ContentEntry::firstOrCreate(['type'=>'homepage','slug'=>'employer'],['title'=>'Develop skills that support your next step.','excerpt'=>'Discover courses across technical, business, creative and care-related fields. Choose a pathway that fits your interests and goals.','image'=>'assets/images/team.jpg','status'=>'published']);
        $homeSections = [
            'benefits' => ['Learn Today for A Better Tomorrow.', 'Find the space, resources and direction to make meaningful progress. Choose a learning pathway built around your next step.', null],
            'benefit-one' => ['A Clearer Learning Path', 'Follow structured subjects and focused resources that keep your learning organized.', 'assets/images/hero.jpg'],
            'benefit-two' => ['Knowledge You Can Build On', 'Read subject content and revisit study PDFs at a pace that supports your understanding.', 'assets/images/study.jpg'],
            'benefit-three' => ['Purposeful Progress', 'Demonstrate your learning through subject examinations and clear academic results.', 'assets/images/workshop.jpg'],
            'popular' => ['Discover Our Popular Courses.', 'Explore a broad range of learning pathways. Find the subject that connects with your interests and goals.', null],
            'faq-section' => ['Frequently Asked Questions', 'Have questions about courses, enrollment or your learning journey? Start with the essentials below.', null],
            'featured-section' => ['Start Learning With Featured Courses.', 'Take a closer look at the pathways available in our catalogue.', null],
            'footer-promo' => ['Your next chapter starts here.', 'Explore courses and find your direction.', 'assets/images/students.jpg'],
        ];
        foreach ($homeSections as $slug => $section) ContentEntry::firstOrCreate(['type'=>'homepage','slug'=>$slug], ['title'=>$section[0],'excerpt'=>$section[1],'image'=>$section[2],'status'=>'published']);
    }

    private function imageFor($category)
    {
        if (in_array($category,['paramedical','ayurvedic','homeopathy'])) return 'assets/images/healthcare.jpg';
        if (in_array($category,['yoga','dance'])) return 'assets/images/yoga.jpg';
        if (in_array($category,['computer','electrical','mechanical','civil','job-oriented'])) return 'assets/images/classroom.jpg';
        if (in_array($category,['hotel-management','retail-management','tailoring','beautician'])) return 'assets/images/workshop.jpg';
        return 'assets/images/study.jpg';
    }
}

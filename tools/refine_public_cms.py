from pathlib import Path
root=Path(__file__).resolve().parents[1]
p=root/'resources/views/public/home.blade.php'
s=p.read_text(encoding='utf-8')
s=s.replace("$employer=$sections->get('employer'); @endphp", """$employer=$sections->get('employer'); $benefits=$sections->get('benefits'); $popular=$sections->get('popular'); $faqSection=$sections->get('faq-section'); $featuredSection=$sections->get('featured-section');
    $accentHeading = function($text){return preg_replace('/(\\S+\\s+\\S+)$/','<span>$1</span>',e($text));};
    $sectionUrl = function($section,$fallback){$path=$section->data['button_url'] ?? $fallback; return preg_match('~^https?://~i',$path) ? $path : url(ltrim($path,'/'));};
@endphp""")
s=s.replace('<span>With Purposeful Learning.</span>', "<span>{{ strip_tags($hero->content ?? '') ?: 'With Purposeful Learning.' }}</span>")
s=s.replace('href="{{ url(\'courses\') }}">Explore Courses', 'href="{{ $sectionUrl($hero,\'courses\') }}">{{ $hero->data[\'button_text\'] ?? \'Explore Courses\' }}', 1)
s=s.replace("{{ asset('assets/images/students.jpg') }}\" alt=\"Students collaborating", "{{ asset($hero->data['secondary_image'] ?? 'assets/images/students.jpg') }}\" alt=\"Students collaborating", 1)
s=s.replace('<h2>Learn Today for <span>A Better Tomorrow.</span></h2><p>Find the space, resources and direction to make meaningful progress.<br>Choose a learning pathway built around your next step.</p>', "<h2>{!! $accentHeading($benefits->title ?? 'Learn Today for A Better Tomorrow.') !!}</h2><p>{{ $benefits->excerpt ?? 'Find the space, resources and direction to make meaningful progress. Choose a learning pathway built around your next step.' }}</p>")
for slug,title,desc,image in [
    ('benefit-one','A Clearer Learning Path','Follow structured subjects and focused resources that keep your learning organized.','hero.jpg'),
    ('benefit-two','Knowledge You Can Build On','Read subject content and revisit study PDFs at a pace that supports your understanding.','study.jpg'),
    ('benefit-three','Purposeful Progress','Demonstrate your learning through subject examinations and clear academic results.','workshop.jpg')]:
    s=s.replace('<h3>'+title+'</h3>',"<h3>{{ $sections->get('"+slug+"')->title ?? '"+title+"' }}</h3>")
    s=s.replace('<p>'+desc+'</p>',"<p>{{ $sections->get('"+slug+"')->excerpt ?? '"+desc+"' }}</p>")
s=s.replace('<h2>Discover Our <span>Popular Courses.</span></h2><p>Explore a broad range of learning pathways.<br>Find the subject that connects with your interests and goals.</p>', "<h2>{!! $accentHeading($popular->title ?? 'Discover Our Popular Courses.') !!}</h2><p>{{ $popular->excerpt ?? 'Explore a broad range of learning pathways. Find the subject that connects with your interests and goals.' }}</p>")
s=s.replace('<h2>Frequently Asked <span>Questions</span></h2><p>Have questions about courses, enrollment or your learning journey?<br>Start with the essentials below.</p>', "<h2>{!! $accentHeading($faqSection->title ?? 'Frequently Asked Questions') !!}</h2><p>{{ $faqSection->excerpt ?? 'Have questions about courses, enrollment or your learning journey? Start with the essentials below.' }}</p>")
s=s.replace('<h2>Start Learning With <span>Featured Courses.</span></h2><p>Take a closer look at the pathways available in our catalogue.</p>', "<h2>{!! $accentHeading($featuredSection->title ?? 'Start Learning With Featured Courses.') !!}</h2><p>{{ $featuredSection->excerpt ?? 'Take a closer look at the pathways available in our catalogue.' }}</p>")
s=s.replace("<h2>{{ $intro->title ?? 'Helping students achieve their learning goals.' }}</h2>","<h2>{!! $accentHeading($intro->title ?? 'Helping students achieve their learning goals.') !!}</h2>")
s=s.replace("<h2>{{ $practical->title ?? 'Practical learning that delivers direction.' }}</h2>","<h2>{!! $accentHeading($practical->title ?? 'Practical learning that delivers direction.') !!}</h2>")
s=s.replace("<h2>{{ $employer->title ?? 'Develop skills that support your next step.' }}</h2>","<h2>{!! $accentHeading($employer->title ?? 'Develop skills that support your next step.') !!}</h2>")
# Preserve a draft/disabled section's publication choice while retaining safe defaults for an unseeded installation.
lines=s.splitlines()
for i,line in enumerate(lines):
    if line.startswith('<section class="hero-shell"'): lines[i]="@if(!$hero || $hero->status==='published')\n"+line
    if line=='</div></section>' and i<15: lines[i]=line+'\n@endif'
    for marker,var in [('<section class="section wrap"><div class="section-heading centered"><span class="eyebrow">A STRONGER START','$benefits'),('<section class="section soft-section"><div class="wrap split-section">','$intro'),('<section class="section wrap" id="popular-courses">','$popular'),('<section class="section soft-section"><div class="wrap"><div class="practical-heading">','$practical'),('<section class="section wrap split-section">','$employer'),('<section class="section soft-section"><div class="wrap"><div class="section-heading centered"><span class="eyebrow">HERE TO HELP','$faqSection'),('<section class="section wrap"><div class="section-heading centered"><span class="eyebrow">YOUR NEXT STEP IS HERE','$featuredSection')]:
        if line.startswith(marker): lines[i]="@if(!"+var+" || "+var+"->status==='published')\n"+line+'\n@endif'
p.write_text('\n'.join(lines)+'\n',encoding='utf-8')
p=root/'app/Http/Controllers/PublicController.php';s=p.read_text(encoding='utf-8').replace("ContentEntry::where('type', 'homepage')->where('status', 'published')->get()->keyBy('slug')", "ContentEntry::where('type', 'homepage')->get()->keyBy('slug')");p.write_text(s,encoding='utf-8')
p=root/'public/assets/public.css';s=p.read_text(encoding='utf-8');s+='\n.split-copy h2 span,.practical-heading h2 span{color:#159b99}\n';p.write_text(s,encoding='utf-8')
print('Editable homepage headings, benefit copy and core section visibility connected.')

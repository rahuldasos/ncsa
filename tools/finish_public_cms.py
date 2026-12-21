from pathlib import Path
root=Path(__file__).resolve().parents[1]
p=root/'resources/views/public/home.blade.php';s=p.read_text(encoding='utf-8')
replacements={
    '<article class="benefit-card"><img src="{{ asset(\'assets/images/hero.jpg\') }}"':'<article class="benefit-card"><img src="{{ asset($sections->get(\'benefit-one\')->image ?? \'assets/images/hero.jpg\') }}"',
    '<article class="benefit-card gold-border"><img src="{{ asset(\'assets/images/study.jpg\') }}"':'<article class="benefit-card gold-border"><img src="{{ asset($sections->get(\'benefit-two\')->image ?? \'assets/images/study.jpg\') }}"',
    '<article class="benefit-card"><img src="{{ asset(\'assets/images/workshop.jpg\') }}"':'<article class="benefit-card"><img src="{{ asset($sections->get(\'benefit-three\')->image ?? \'assets/images/workshop.jpg\') }}"',
    '<ul class="check-grid"><li>Focused learning pathways</li><li>Subject-wise study materials</li><li>In-portal PDF reading</li><li>Clear assessment process</li></ul>':"@if($intro && $intro->content)<div class=\"rich-content\">{!! $intro->content !!}</div>@else<ul class=\"check-grid\"><li>Focused learning pathways</li><li>Subject-wise study materials</li><li>In-portal PDF reading</li><li>Clear assessment process</li></ul>@endif",
    '<ul class="check-grid"><li>Technical & vocational courses</li><li>Business & creative pathways</li><li>A connected student portal</li><li>Downloadable learning PDFs</li><li>Subject-wise examinations</li><li>Secure academic records</li></ul>':"@if($employer && $employer->content)<div class=\"rich-content\">{!! $employer->content !!}</div>@else<ul class=\"check-grid\"><li>Technical & vocational courses</li><li>Business & creative pathways</li><li>A connected student portal</li><li>Downloadable learning PDFs</li><li>Subject-wise examinations</li><li>Secure academic records</li></ul>@endif",
}
for old,new in replacements.items():
    s=s.replace(old,new)
p.write_text(s,encoding='utf-8')
p=root/'resources/views/layouts/public.blade.php';s=p.read_text(encoding='utf-8')
s=s.replace("$customMenus = \\App\\Models\\ContentEntry::where('type','menu')->where('status','published')->orderBy('sort_order')->get();", "$customMenus = \\App\\Models\\ContentEntry::where('type','menu')->where('status','published')->orderBy('sort_order')->get();\n    $footerPromo = \\App\\Models\\ContentEntry::where('type','homepage')->where('slug','footer-promo')->first();")
s=s.replace("asset(setting('logo','assets/images/logo.svg'))", "asset(setting('logo') ?: 'assets/images/logo.svg')")
s=s.replace('<div class="footer-promo"><img src="{{ asset(\'assets/images/students.jpg\') }}"', '@if(!$footerPromo || $footerPromo->status===\'published\')<div class="footer-promo"><img src="{{ asset($footerPromo->image ?? \'assets/images/students.jpg\') }}"')
s=s.replace('<h3>Your next chapter<br>starts here.</h3>', "<h3>{{ $footerPromo->title ?? 'Your next chapter starts here.' }}</h3>")
s=s.replace('Explore Courses <span class="button-icon">↗</span></a></div></div>\n    </div>', 'Explore Courses <span class="button-icon">↗</span></a></div></div>@endif\n    </div>')
p.write_text(s,encoding='utf-8')
print('Homepage images/content and footer promotion connected.')

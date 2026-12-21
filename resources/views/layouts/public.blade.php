@php
    $brand = setting('company_name', 'National Council of Skill Academy');
    $seo = $seo ?? [];
    $title = $seo['title'] ?? (request()->routeIs('public.home') && setting('seo_title') ? setting('seo_title') : trim($__env->yieldContent('title', 'Learn. Build. Grow.')).' | NCSA');
    $description = $seo['description'] ?? (setting('seo_description') ?: 'Explore practical learning pathways with National Council of Skill Academy. Discover courses, study focused subjects and take your next step.');
    $keywords = trim($seo['keywords'] ?? '') ?: setting('seo_keywords', '');
    $navigationCategories = \App\Models\Category::where('is_published',true)->orderBy('sort_order')->orderBy('name')->get();
    $customMenus = \App\Models\ContentEntry::where('type','menu')->where('status','published')->orderBy('sort_order')->get();
    $footerPromo = \App\Models\ContentEntry::where('type','homepage')->where('slug','footer-promo')->first();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title><meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $seo['robots'] ?? 'index,follow' }}">
    @if(!empty($keywords))<meta name="keywords" content="{{ $keywords }}">@endif
    <link rel="canonical" href="{{ $seo['canonical'] ?? request()->url() }}">
    <meta property="og:title" content="{{ $title }}"><meta property="og:description" content="{{ $description }}"><meta property="og:type" content="website"><meta property="og:url" content="{{ request()->url() }}">
    <meta property="og:image" content="{{ asset(($seo['image'] ?? null) ?: (setting('seo_image') ?: 'assets/images/students.jpg')) }}">
    <meta name="twitter:card" content="summary_large_image">
    @include('partials.favicon')
    <link rel="stylesheet" href="{{ asset('assets/public.css').'?v='.filemtime(public_path('assets/public.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/floating-call.css').'?v='.filemtime(public_path('assets/floating-call.css')) }}">
    <script defer src="{{ asset('assets/public.js').'?v='.filemtime(public_path('assets/public.js')) }}"></script>
    @stack('head')
@include('partials.searchable-selects')
    <link rel="stylesheet" href="{{ asset('assets/public-theme.css').'?v='.filemtime(public_path('assets/public-theme.css')) }}">
</head>
<body class="public-site">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
    @php
        $headerPhone = (string) setting('phone');
        $headerCallNumber = preg_replace('/[^+0-9]/', '', $headerPhone);
        $socialIcons = [
            'facebook' => ['Facebook', 'M14 21v-8h3l.5-3H14V8c0-1 .4-2 2-2h2V3h-3c-3 0-5 2-5 5v2H7v3h3v8z'],
            'instagram' => ['Instagram', 'M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3zm5 3a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6zm5.5-3.75a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5z'],
            'youtube' => ['YouTube', 'M21.6 7.2a2.8 2.8 0 0 0-2-2C17.8 4.7 12 4.7 12 4.7s-5.8 0-7.6.5a2.8 2.8 0 0 0-2 2A29 29 0 0 0 2 12a29 29 0 0 0 .4 4.8 2.8 2.8 0 0 0 2 2c1.8.5 7.6.5 7.6.5s5.8 0 7.6-.5a2.8 2.8 0 0 0 2-2A29 29 0 0 0 22 12a29 29 0 0 0-.4-4.8zM10 15.3V8.7l5.7 3.3z'],
        ];
    @endphp
    <div class="header-topbar">
        <div class="wrap header-topbar-inner">
            <strong>An ISO 9001:2015 Certified Organization</strong>
            <div class="header-topbar-contact">
                @if(preg_match('/^\+?[0-9]+$/', $headerCallNumber))
                    <a class="header-topbar-phone" href="tel:{{ $headerCallNumber }}">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 18 18 0 0 1-7.9-2.8 18 18 0 0 1-5.5-5.5 18 18 0 0 1-2.8-8A2 2 0 0 1 5.6 3h3a2 2 0 0 1 2 1.7l.6 3a2 2 0 0 1-.5 2.1L9.4 11a14 14 0 0 0 5.5 5.5l1.2-1.3a2 2 0 0 1 2.1-.5l3 .6a2 2 0 0 1 .8 1.6z"/>
                        </svg>
                        {{ $headerPhone }}
                    </a>
                @endif
                @foreach($socialIcons as $network => [$label, $iconPath])
                    @php
                        $socialUrl = setting($network.'_url') ?: setting('social_'.$network);
                        $hasSocialUrl = is_string($socialUrl) && preg_match('~^https?://~i', $socialUrl);
                    @endphp
                    @if($hasSocialUrl)
                        <a class="header-topbar-social" href="{{ $socialUrl }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $label }}">
                    @else
                        <span class="header-topbar-social">
                    @endif
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true" focusable="false">
                                <path fill-rule="evenodd" d="{{ $iconPath }}"/>
                            </svg>
                    @if($hasSocialUrl)
                        </a>
                    @else
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
    <div class="wrap nav-bar">
        <a class="brand" href="{{ url('/') }}" aria-label="{{ $brand }} home"><img src="{{ asset(setting('logo') ?: 'assets/images/logo.svg') }}" alt="{{ $brand }}" width="190" height="50"></a>
        <button type="button" class="mobile-toggle" aria-label="Open navigation" aria-expanded="false" aria-controls="main-nav"><span></span><span></span><span></span></button>
        <nav id="main-nav" class="main-nav" aria-label="Main navigation">
            <a class="{{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">Home</a>
            <div class="nav-dropdown"><button type="button" data-menu-toggle aria-expanded="false" aria-controls="about-menu">About Us <svg class="nav-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button><div id="about-menu" class="dropdown-panel"><a href="{{ url('about-us') }}">About NCSA</a><a href="{{ url('mission-vision') }}">Mission & Vision</a><a href="{{ url('team') }}">Our Team</a><a href="{{ url('faculty') }}">Faculty</a><a href="{{ url('facilities') }}">Learning Facilities</a><a href="{{ url('international-student-support') }}">International Support</a><a href="{{ url('downloads') }}">Downloads</a></div></div>
            <div class="nav-dropdown nav-courses"><button type="button" data-menu-toggle aria-expanded="false" aria-controls="courses-megamenu" class="{{ request()->is('courses','courses/*','course-categories','course-categories/*')?'active':'' }}">Courses <svg class="nav-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                <div id="courses-megamenu" class="dropdown-panel course-menu" aria-label="Course categories">
                    <div class="mega-heading"><div><strong>Explore course categories</strong><span>Choose a field to find your course.</span></div><a href="{{ url('courses') }}" class="mega-all">View all courses <span aria-hidden="true">→</span></a></div>
                    <div class="mega-categories">
                    @forelse($navigationCategories as $navCategory)
                        <a class="mega-category" href="{{ url('course-categories/'.$navCategory->slug) }}">
                            <span class="category-thumbnail" aria-hidden="true">
                                @if(filled($navCategory->image))
                                    <img src="{{ asset($navCategory->image) }}" alt="" width="30" height="30" loading="lazy">
                                @else
                                    {{ mb_strtoupper(mb_substr(ltrim($navCategory->name), 0, 1)) }}
                                @endif
                            </span>
                            <span class="category-name">{{ $navCategory->name }}</span>
                            <svg class="category-arrow" viewBox="0 0 16 16" width="15" height="15" aria-hidden="true" focusable="false"><path d="M3 8h9M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    @empty<a class="mega-category" href="{{ url('courses') }}">Explore all courses →</a>@endforelse
                    </div>
                    <div class="mega-footer"><a href="{{ url('course-categories') }}">View all categories</a><a href="{{ url('contact-us') }}">Need help choosing? Contact us →</a></div>
                </div>
            </div>
            <div class="nav-dropdown">
                <button type="button" data-menu-toggle aria-expanded="false" aria-controls="admission-menu">Admission <svg class="nav-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                <div id="admission-menu" class="dropdown-panel">
                    <a href="{{ url('student') }}">Online Admission</a>
                    <a href="{{ url('notices') }}">Notice</a>
                    <a href="{{ url('student/exams') }}">Exam</a>
                </div>
            </div>
            <a href="{{ url('jobs') }}">Jobs</a>
            <div class="nav-dropdown"><button type="button" data-menu-toggle aria-expanded="false" aria-controls="more-menu">More <svg class="nav-chevron" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button><div id="more-menu" class="dropdown-panel"><a href="{{ url('gallery') }}">Gallery</a><a href="{{ url('faqs') }}">FAQs</a></div></div>
            <a class="{{ request()->is('verify','verify/*')?'active':'' }}" href="{{ url('verify') }}">Verify Documents</a>
            <a href="{{ url('contact-us') }}">Contact Us</a>
            @foreach($customMenus->filter(fn($menu)=>($menu->data['location'] ?? 'header')==='header') as $customMenu)
                @foreach(($customMenu->data['items'] ?? [['label'=>$customMenu->title,'url'=>$customMenu->data['url'] ?? '']]) as $menuItem)
                    @if(!empty($menuItem['url']))<a href="{{ preg_match('~^https?://~i',$menuItem['url']) ? $menuItem['url'] : url(ltrim($menuItem['url'],'/')) }}">{{ $menuItem['label'] }}</a>@endif
                @endforeach
            @endforeach
        </nav>
        <div class="nav-actions"><a class="button button-aqua button-small" href="{{ url('student') }}">Enroll Now <span class="button-icon">↗</span></a><a class="button button-gold button-small" href="{{ url('login') }}">Login <span class="button-icon">↗</span></a></div>
    </div>
</header>
<main id="main">
    @if(session('success'))<div class="wrap"><div class="alert alert-success" role="status">{{ session('success') }}</div></div>@endif
    @if($errors->any())<div class="wrap"><div class="alert alert-error" role="alert"><strong>Please check the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
    @yield('content')
</main>
<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-intro">
            <a href="{{ url('/') }}"><img class="footer-logo" src="{{ asset(setting('logo') ?: 'assets/images/logo.svg') }}" alt="{{ $brand }}" width="190"></a>
            <p>{{ setting('footer_text', \App\Services\Settings::DEFAULT_FOOTER_TEXT) }}</p>
            <div class="footer-socials">
                @foreach(['facebook' => 'f', 'instagram' => '◎', 'youtube' => '▶', 'linkedin' => 'in'] as $network => $symbol)
                    @php
                        [$label, $iconPath] = $socialIcons[$network] ?? ['LinkedIn', null];
                        $socialUrl = setting($network.'_url') ?: setting('social_'.$network);
                        $hasSocialUrl = is_string($socialUrl) && preg_match('~^https?://~i', $socialUrl);
                    @endphp
                    @if($hasSocialUrl)
                        <a href="{{ $socialUrl }}" rel="noopener noreferrer" target="_blank" aria-label="{{ $label }}">
                            <span @class(['footer-social-symbol' => $iconPath]) aria-hidden="true">{{ $symbol }}</span>
                    @elseif($iconPath)
                        <span class="footer-social-unlinked" role="img" aria-label="{{ $label }}">
                    @endif
                    @if($iconPath)
                        <svg class="footer-social-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false">
                            <path fill-rule="evenodd" d="{{ $iconPath }}"/>
                        </svg>
                    @endif
                    @if($hasSocialUrl)
                        </a>
                    @elseif($iconPath)
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
        <div><h3>Explore NCSA</h3><a href="{{ url('about-us') }}">About the Academy</a><a href="{{ url('mission-vision') }}">Mission & Vision</a><a href="{{ url('course-categories') }}">Course Categories</a><a href="{{ url('courses') }}">All Courses</a><a href="{{ url('gallery') }}">Gallery</a><a href="{{ url('jobs') }}">Job Opportunities</a></div>
        <div><h3>Student Support</h3><a href="{{ url('student') }}">Online Admission</a><a href="{{ url('student/dashboard') }}">Student Portal</a><a href="{{ url('verify/marksheet') }}">Verify Marksheet</a><a href="{{ url('verify/certificate') }}">Verify Certificate</a><a href="{{ url('downloads') }}">Downloads</a><a href="{{ url('faqs') }}">Frequently Asked Questions</a></div>
        <div>
            <h3>Get in Touch</h3>
            <p class="footer-contact-name">{{ $brand }}</p>
            @if(setting('phone'))<a href="tel:{{ preg_replace('/[^+0-9]/','',setting('phone')) }}">☎ {{ setting('phone') }}</a>@endif
            @if(setting('email'))<a href="mailto:{{ setting('email') }}">✉ {{ setting('email') }}</a>@endif
            @if(setting('address'))<p>{{ setting('address') }}</p>@endif
            @if($registeredAddress = setting('registered_address', \App\Services\Settings::DEFAULT_REGISTERED_ADDRESS))
                <p><strong>Registered address</strong><br><span class="registered-address">{{ $registeredAddress }}</span></p>
            @endif
            <a href="{{ url('contact-us') }}">Contact our team →</a>
            <a href="{{ url('international-student-support') }}">International Student Support</a>
        </div>
        @if(!$footerPromo || $footerPromo->status==='published')<div class="footer-promo"><img src="{{ asset($footerPromo->image ?? 'assets/images/students.jpg') }}" alt="Students sharing ideas at a table" loading="lazy"><div><h3>{{ $footerPromo->title ?? 'Your next chapter starts here.' }}</h3><a class="button button-gold button-small" href="{{ url('courses') }}">Explore Courses <span class="button-icon">↗</span></a></div></div>@endif
    </div>
    <div class="wrap footer-bottom"><span>{{ setting('copyright_text') ?: '© '.date('Y').' '.$brand.'. All rights reserved.' }}</span><div><a href="{{ url('privacy-policy') }}">Privacy</a><a href="{{ url('terms-and-conditions') }}">Terms</a><a href="{{ url('refund-policy') }}">Refund Policy</a><a href="{{ url('shipping-policy') }}">Document Delivery</a>@foreach($customMenus->filter(fn($menu)=>($menu->data['location'] ?? '')==='footer') as $customMenu)@foreach(($customMenu->data['items'] ?? [['label'=>$customMenu->title,'url'=>$customMenu->data['url'] ?? '']]) as $menuItem)@if(!empty($menuItem['url']))<a href="{{ preg_match('~^https?://~i',$menuItem['url']) ? $menuItem['url'] : url(ltrim($menuItem['url'],'/')) }}">{{ $menuItem['label'] }}</a>@endif @endforeach @endforeach</div></div>
</footer>
@include('partials.floating-call')
@stack('scripts')
</body></html>

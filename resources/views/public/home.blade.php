@extends('layouts.public')
@section('title', 'Learn. Build. Grow.')
@section('content')
@php
    $hero = $sections->get('hero');
    $hero = $hero?->status === 'published' ? $hero : null;
    $intro = $sections->get('introduction');
    $popular = $sections->get('popular');
    $phone = (string) setting('phone');
    $callNumber = preg_replace('/[^+0-9]/', '', $phone);
    $announcement = setting('homepage_announcement', \App\Services\Settings::DEFAULT_HOMEPAGE_ANNOUNCEMENT);
@endphp

<section class="home-hero-slides" aria-label="Homepage highlights">
    <h1 class="sr-only">{{ setting('company_name', 'National Council of Skill Academy') }}</h1>
    @if($heroSlides->isNotEmpty())
        @include('public.home-carousel', ['slides' => $heroSlides, 'label' => 'Homepage banners', 'trackId' => 'home-hero-track'])
    @else
        @php($heroLink = $hero->data['button_url'] ?? '/courses')
        <a class="home-hero-fallback" href="{{ preg_match('~^https?://~i', $heroLink) ? $heroLink : url(ltrim($heroLink, '/')) }}"
            aria-label="{{ $hero->data['button_text'] ?? 'Explore Courses' }}">
            <img src="{{ asset($hero?->image ?: 'assets/images/hero.jpg') }}" alt="">
        </a>
    @endif
</section>

@if(filled($announcement))
    <div class="home-announcement">
        <p class="wrap home-announcement-track">
            <span>{{ $announcement }}</span>
            <span class="home-announcement-copy" aria-hidden="true">{{ $announcement }}</span>
        </p>
    </div>
@endif

<section class="home-section wrap home-affiliations" aria-labelledby="home-affiliations-heading" data-home-strip>
    <h2 id="home-affiliations-heading">Affiliations &amp; Recognition</h2>
    <div class="home-strip-track home-affiliation-track" id="home-affiliation-track" data-strip-track>
        @for($index = 0; $index < 10; $index++)
            <div class="home-affiliation-logo">
                <div class="home-affiliation-badge">
                    <img src="{{ asset('assets/uploads/df5f2b39-856f-4b7c-a91e-4c68de905ff9.png') }}" alt="{{ $index === 0 ? 'National Council of Skill Academy' : '' }}" loading="lazy">
                </div>
            </div>
        @endfor
    </div>
    @if($recognition)
        <a class="text-link" href="{{ url('recognition') }}">{{ $recognition->title }}</a>
    @endif
</section>

<div class="wrap home-information">
    <section class="home-information-panel" aria-labelledby="home-about-heading">
        <h2 id="home-about-heading">About NCSA</h2>
        <p>{{ ($intro?->status === 'published' ? $intro->excerpt : null) ?: 'The National Council of Skill Academy brings practical courses, subject-by-subject study materials and assessments together in one student portal.' }}</p>
        <a class="text-link" href="{{ url('about-us') }}">More about NCSA ↗</a>
    </section>

    <section class="home-information-panel home-gallery" aria-labelledby="home-gallery-heading">
        <h2 id="home-gallery-heading">Gallery</h2>
        @if($gallerySlides->isNotEmpty())
            @include('public.home-carousel', ['slides' => $gallerySlides, 'label' => 'Gallery photographs', 'trackId' => 'home-gallery-track'])
        @else
            <p>New photos will appear here when a gallery album is published.</p>
        @endif
    </section>

    <section class="home-information-panel" aria-labelledby="home-notices-heading" data-home-notices>
        <div class="home-notice-heading">
            <h2 id="home-notices-heading">Notices</h2>
            @if($notices->count() > 1)
                <div class="home-scroll-controls" data-scroll-controls hidden>
                    <button type="button" aria-label="Previous notice" aria-controls="home-notice-list" data-scroll-step="-1">↑</button>
                    <button type="button" aria-label="Next notice" aria-controls="home-notice-list" data-scroll-step="1">↓</button>
                </div>
            @endif
        </div>
        @if($notices->isNotEmpty())
            <ul class="home-notice-list" id="home-notice-list" data-notice-list>
                @foreach($notices as $notice)
                    <li><a href="{{ url('notices/'.$notice->slug) }}">{{ $notice->title }}</a></li>
                @endforeach
            </ul>
        @else
            <p>There are no notices at the moment.</p>
        @endif
    </section>
</div>

<section class="home-section home-categories" aria-labelledby="home-categories-heading" data-home-strip>
    <div class="wrap">
        <div class="home-strip-heading">
            <h2 id="home-categories-heading">Course Categories</h2>
            <div class="home-scroll-controls" data-scroll-controls hidden>
                <button type="button" aria-label="Previous category" aria-controls="home-category-track" data-scroll-step="-1">‹</button>
                <button type="button" aria-label="Next category" aria-controls="home-category-track" data-scroll-step="1">›</button>
            </div>
        </div>
        <div class="home-strip-track home-category-track" id="home-category-track" data-strip-track>
            @foreach($categories as $category)
                <a class="category-card" href="{{ url('course-categories/'.$category->slug) }}">
                    <div><img src="{{ asset($category->image ?: 'assets/images/study.jpg') }}" alt="" loading="lazy"></div>
                    <h3>{{ $category->name }}</h3>
                </a>
            @endforeach
        </div>
    </div>
</section>

@if(!$popular || $popular->status === 'published')
    @include('public.course-grid-section', [
        'sectionId' => 'popular-courses',
        'heading' => $popular->title ?? 'Popular Courses',
        'courses' => $courses,
    ])
    <div class="wrap center-action">
        <a class="button button-gold" href="{{ route('public.courses') }}">Explore all courses</a>
    </div>
@endif

<section class="home-section wrap home-guidance" aria-labelledby="home-counselling-heading">
    <div class="home-guidance-copy">
        <span class="eyebrow">LET'S FIND YOUR NEXT STEP</span>
        <h2 id="home-counselling-heading">Need guidance choosing the <span>right course?</span></h2>
        <p>Talk to our course counsellor about your education, interests, and goals. We can help you compare your options and understand how to get started.</p>
        <ul class="check-list">
            <li>Explore courses that match your interests.</li>
            <li>Get guidance on eligibility, duration, and fees.</li>
            <li>Understand the admission process and documents required.</li>
        </ul>
        <p>Send us an enquiry using the form, and our team will get in touch.</p>
        @if(preg_match('/^\+?[0-9]+$/', $callNumber))
            <a class="button button-navy" href="tel:{{ $callNumber }}">Call {{ $phone }} <span aria-hidden="true">↗</span></a>
        @endif
    </div>
    @include('public.enquiry-form', ['courses' => $enquiryCourses])
</section>
@endsection

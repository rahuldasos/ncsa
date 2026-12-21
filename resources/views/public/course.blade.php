@extends('layouts.public')
@section('title',$course->name)
@section('content')
<section class="page-hero course-detail-hero"><div class="wrap"><div class="breadcrumb"><a href="{{ url('/') }}">Home</a><span>/</span><a href="{{ url('courses') }}">Courses</a><span>/</span><a href="{{ url('course-categories/'.$course->category->slug) }}">{{ $course->category->name }}</a></div><span class="eyebrow">{{ $course->code }} @if($course->is_demo) · DEMONSTRATION COURSE @endif</span><h1>{{ $course->name }}</h1><p>A focused pathway for your next chapter in learning.</p></div></section>
<section class="section wrap course-detail-layout"><div><img class="course-cover" src="{{ asset($course->image ?: 'assets/images/study.jpg') }}" alt="{{ $course->name }}"><div class="course-byline"><span>Published by {{ $course->author->name ?? 'NCSA Academic Team' }}</span><span>Updated {{ $course->updated_at->format('d M Y') }}</span></div>@include('partials.course-content', ['course' => $course])<div class="subject-preview"><h2>Course Subjects</h2><p>Your learning is organized into the following subjects.</p>@forelse($course->subjects as $subject)<details><summary><span>{{ str_pad($loop->iteration,2,'0',STR_PAD_LEFT) }}</span>{{ $subject->title }}<b>+</b></summary><div>{{ \Illuminate\Support\Str::limit(\App\Services\Html::text($subject->content ?? ''),220) }}</div></details>@empty<div class="notice-panel">The subject curriculum is being prepared. Contact admissions for current availability.</div>@endforelse</div></div><aside class="course-detail-sidebar"><section class="course-enrollment-card"><span class="eyebrow">YOUR LEARNING PATHWAY</span><h2>Course at a glance</h2><dl><div><dt>Course code</dt><dd>{{ $course->code }}</dd></div><div><dt>Category</dt><dd>{{ $course->category->name }}</dd></div><div><dt>Duration</dt><dd>{{ $course->duration }}</dd></div><div><dt>Eligibility</dt><dd>{{ $course->eligibility }}</dd></div><div><dt>Fee:</dt><dd class="price" data-local-course-fee data-fee-inr="{{ $course->formattedFee('INR') }}" data-fee-usd="{{ $course->formattedFee('USD') }}">{{ $course->formattedFee('USD') }}</dd></div></dl>@if($course->enrollment_enabled)<a class="button button-gold full-width" href="{{ url('student?course_id='.$course->id) }}">Enroll Now <span class="button-icon">↗</span></a><p class="card-footnote">Already have an account? <a href="{{ url('login?course_id='.$course->id) }}">Log in to enroll.</a></p>@else<div class="enrollment-notice"><strong>Enrollment opening soon</strong><p>The approved curriculum and assessments are being prepared for this course.</p></div><a class="button button-aqua full-width" href="{{ url('contact-us') }}">Ask About This Course ↗</a>@endif<div class="secure-note">▤ Structured subjects<br>↗ Online learning resources<br>✓ Subject-level assessment</div></section>
<section class="course-contact-card" aria-labelledby="course-contact-heading">
    @php
        $phone = setting('phone');
        $phoneLink = preg_replace('/[^+0-9]/', '', (string) $phone);
    @endphp
    <h2 id="course-contact-heading">Have questions about this course?</h2>
    <p>Our course councilor can help with the syllabus, eligibility, and how to enroll.</p>
    @if(preg_match('/^\+?[0-9]+$/', $phoneLink))
        <a href="tel:{{ $phoneLink }}">Call us at {{ $phone }}</a>
    @else
        <a href="{{ url('contact-us') }}">Contact admissions</a>
    @endif
</section>
</aside></section>
@if($related->isNotEmpty())
    @include('public.course-grid-section', [
        'sectionId' => 'related-courses',
        'heading' => 'Related Courses',
        'courses' => $related,
    ])
@endif
@endsection
@push('head')<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'Course','name'=>$course->name,'description'=>strip_tags(\Illuminate\Support\Str::limit($course->content,250)),'provider'=>['@type'=>'Organization','name'=>setting('company_name','National Council of Skill Academy'),'sameAs'=>url('/')]],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES) !!}</script>@endpush
@push('scripts')
<script defer src="{{ asset('assets/course-fees.js').'?v='.filemtime(public_path('assets/course-fees.js')) }}"></script>
@endpush

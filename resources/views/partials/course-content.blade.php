@if($course->content_mode === 'html')
    @include('partials.isolated-content', ['contentTitle' => $course->name.' course details', 'frameUrl' => route('public.course.html',$course)])
@else
    <div class="{{ $contentClass ?? 'rich-content' }}">{!! ($sanitize ?? false) ? \App\Services\CourseContentHtml::clean($course->content ?? '') : ($course->content ?? '') !!}</div>
@endif

@once
    @push('scripts')
        <script defer src="{{ asset('assets/course-content.js').'?v='.filemtime(public_path('assets/course-content.js')) }}"></script>
    @endpush
@endonce

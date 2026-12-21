@if(data_get($subject,'content_mode','visual') === 'html')
    @include('partials.isolated-content', ['contentTitle' => data_get($subject,'title').' learning content'])
@else
    <div class="{{ $contentClass ?? 'rich-content' }}">{!! ($sanitize ?? false) ? \App\Services\CourseContentHtml::clean(data_get($subject,'content','')) : data_get($subject,'content','') !!}</div>
@endif

@once
    @push('scripts')
        <script defer src="{{ asset('assets/course-content.js').'?v='.filemtime(public_path('assets/course-content.js')) }}"></script>
    @endpush
@endonce

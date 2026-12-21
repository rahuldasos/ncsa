@if(($page->content_mode ?? 'visual') === 'html')
    @include('partials.isolated-content', ['contentTitle' => $page->title.' page content', 'frameUrl' => route('public.page.html', $page)])
@else
    <div class="{{ $contentClass ?? 'rich-content' }}">{!! ($sanitize ?? false) ? \App\Services\CourseContentHtml::clean($page->content ?? '') : ($page->content ?? '') !!}</div>
@endif
@once
    @push('scripts')
        <script defer src="{{ asset('assets/course-content.js').'?v='.filemtime(public_path('assets/course-content.js')) }}"></script>
    @endpush
@endonce

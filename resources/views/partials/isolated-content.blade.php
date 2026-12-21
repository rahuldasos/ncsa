<iframe data-course-html-frame title="{{ $contentTitle }}" sandbox="allow-scripts allow-forms allow-popups" src="{{ $frameUrl }}" style="display:block;width:100%;height:400px;border:0"></iframe>
@once
    @push('scripts')
        <script defer src="{{ asset('assets/course-html.js').'?v='.filemtime(public_path('assets/course-html.js')) }}"></script>
    @endpush
@endonce

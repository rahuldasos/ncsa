<section class="course-grid-section wrap" id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-heading">
    <h2 id="{{ $sectionId }}-heading">{{ $heading }}</h2>
    <div class="course-grid compact-course-grid">
        @foreach($courses as $gridCourse)
            <a class="course-card" href="{{ url('courses/'.$gridCourse->slug) }}">
                <div class="course-image">
                    <img src="{{ asset($gridCourse->image ?: 'assets/images/study.jpg') }}" alt="" loading="lazy">
                    <span class="course-price">{{ preg_replace('/\.00$/', '', $gridCourse->formattedFee('INR')) }}</span>
                </div>
                <div class="course-card-body">
                    <h3>{{ $gridCourse->name }}</h3>
                </div>
            </a>
        @endforeach
    </div>
</section>

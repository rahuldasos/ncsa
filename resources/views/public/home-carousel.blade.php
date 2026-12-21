<div aria-label="{{ $label }}" role="group" data-home-carousel>
    <div class="home-hero-track" id="{{ $trackId }}" data-hero-track>
        @foreach($slides as $slide)
            <a class="home-hero-slide" href="{{ $slide['href'] }}">
                <img src="{{ asset($slide['image']) }}" alt="{{ $slide['alt'] }}" @if($trackId !== 'home-hero-track' || !$loop->first) loading="lazy" @endif>
            </a>
        @endforeach
    </div>
    @if($slides->count() > 1)
        <div class="home-hero-controls" data-hero-controls hidden>
            <button type="button" aria-label="Previous slide" aria-controls="{{ $trackId }}" data-hero-previous>‹</button>
            <span aria-live="{{ $trackId === 'home-hero-track' ? 'off' : 'polite' }}" data-hero-position>1 / {{ $slides->count() }}</span>
            <button type="button" aria-label="Next slide" aria-controls="{{ $trackId }}" data-hero-next>›</button>
        </div>
    @endif
</div>

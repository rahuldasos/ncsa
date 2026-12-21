@php($callNumber = preg_replace('/[^+0-9]/', '', (string) setting('phone')))
@if(preg_match('/^\+?[0-9]+$/', $callNumber))
    <a class="floating-call" href="tel:{{ $callNumber }}" aria-label="Call us">
        <span class="floating-call-tooltip" aria-hidden="true">Any query? Tap me…</span>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 18 18 0 0 1-7.9-2.8 18 18 0 0 1-5.5-5.5 18 18 0 0 1-2.8-8A2 2 0 0 1 5.6 3h3a2 2 0 0 1 2 1.7l.6 3a2 2 0 0 1-.5 2.1L9.4 11a14 14 0 0 0 5.5 5.5l1.2-1.3a2 2 0 0 1 2.1-.5l3 .6a2 2 0 0 1 .8 1.6z"/>
        </svg>
    </a>
@endif

@extends('layouts.public')
@section('title','Contact Us')
@section('content')
<section class="page-hero"><div class="wrap"><div class="breadcrumb"><a href="{{ url('/') }}">Home</a><span>/</span>Contact Us</div><span class="eyebrow">LET'S CONNECT</span><h1>Here for Your <span>Next Step.</span></h1><p>Questions about a course or your student journey? Send our team a message.</p></div></section>
<section class="section wrap contact-layout"><aside><span class="eyebrow">NATIONAL COUNCIL OF SKILL ACADEMY</span><h2>Get in touch<br>with our team.</h2><p>Ask about course availability, enrollment, learning resources or your academic documents.</p>@if(setting('phone'))<div class="contact-method"><span>☎</span><div><h3>Call Us</h3><a href="tel:{{ preg_replace('/[^+0-9]/','',setting('phone')) }}">{{ setting('phone') }}</a></div></div>@endif @if(setting('email'))<div class="contact-method"><span>✉</span><div><h3>Email Us</h3><a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></div></div>@endif @if(setting('address'))<div class="contact-method"><span>⌖</span><div><h3>Visit Us</h3><p>{{ setting('address') }}</p></div></div>@endif
@if($registeredAddress = setting('registered_address', \App\Services\Settings::DEFAULT_REGISTERED_ADDRESS))
    <div class="contact-method">
        <span aria-hidden="true">⌖</span>
        <div><h3>Registered Address</h3><p class="registered-address">{{ $registeredAddress }}</p></div>
    </div>
@endif
<div class="contact-note">Already a student? <a href="{{ url('login') }}">Log in to your portal →</a></div></aside>
@include('public.enquiry-form')
</section>
@endsection

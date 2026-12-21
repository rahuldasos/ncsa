@extends('layouts.public')
@section('title',$page->title)
@section('content')
<section class="page-hero"><div class="wrap"><div class="breadcrumb"><a href="{{ url('/') }}">Home</a><span>/</span>{{ $page->title }}</div><span class="eyebrow">NATIONAL COUNCIL OF SKILL ACADEMY</span><h1>{{ $page->title }}</h1>@if($page->excerpt)<p>{{ $page->excerpt }}</p>@endif</div></section>
<section class="section wrap article-layout"><article class="rich-content">@if($page->image)<img class="article-image" src="{{ asset($page->image) }}" alt="{{ $page->title }}">@endif
@include('partials.page-content', ['page' => $page])</article><aside class="article-sidebar"><span class="eyebrow">YOUR NEXT CHAPTER</span><h2>Find a course<br>that fits you.</h2><p>Explore learning pathways across a broad range of fields.</p><a class="button button-gold" href="{{ url('courses') }}">Explore Courses ↗</a><hr><h3>Here to help</h3><p>Get in touch with our team for course and student support.</p><a class="text-link" href="{{ url('contact-us') }}">Contact the Academy →</a></aside></section>
@endsection

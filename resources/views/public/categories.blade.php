@extends('layouts.public')
@section('title','Course Categories')
@section('content')
<section class="page-hero"><div class="wrap"><div class="breadcrumb"><a href="{{ url('/') }}">Home</a><span>/</span>Course Categories</div><span class="eyebrow">EXPLORE THE POSSIBILITIES</span><h1>Find Your <span>Field.</span></h1><p>Choose a category and discover the learning pathways within it.</p></div></section>
<section class="section wrap"><div class="category-grid">@foreach($categories as $category)<a class="category-card" href="{{ url('course-categories/'.$category->slug) }}"><div><img src="{{ asset($category->image ?: 'assets/images/study.jpg') }}" alt="" loading="lazy"><span>↗</span></div><h2>{{ $category->name }}</h2><p>{{ $category->courses_count }} {{ \Illuminate\Support\Str::plural('course',$category->courses_count) }}</p></a>@endforeach</div></section>
@endsection

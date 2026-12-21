@extends('layouts.auth')
@section('title','Sign in')
@section('auth-brand')
    <img src="{{ asset(setting('logo') ?: 'assets/images/logo.svg') }}" alt="{{ setting('company_name', 'NCSA') }}" width="150" style="height:auto;max-height:85px;object-fit:contain;background:#fff;padding:6px;border-radius:5px;margin-inline:auto">
@endsection
@section('content')<span class="eyebrow">WELCOME BACK</span><h1>Continue your journey.</h1><p>Sign in to your student, administrator or staff account.</p><form method="post" action="{{ url('login') }}">@csrf<div class="form-group"><label for="login">Username / mobile number or email</label><input id="login" name="login" value="{{ old('login') }}" autocomplete="username" placeholder="Mobile number without calling code, or email" required autofocus></div><div class="form-group"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div><div class="auth-links"><label class="check-line"><input type="checkbox" name="remember" value="1">Remember me</label><a href="{{ url('forgot-password') }}">Forgot password?</a></div><button class="btn btn-block" type="submit">Sign in →</button></form>@endsection
@section('bottom')<div class="auth-bottom">New to NCSA? <a href="{{ url('student') }}"><strong>Apply for a course</strong></a></div>@endsection

@extends('layouts.auth')
@section('title','Forgot password')
@section('content')<span class="eyebrow">ACCOUNT RECOVERY</span><h1>Reset your password.</h1><p>Enter the email address registered with your account. We will send a secure reset link.</p><form method="post" action="{{ url('forgot-password') }}">@csrf<div class="form-group"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></div><button class="btn btn-block">Send reset link →</button></form>@endsection
@section('bottom')<div class="auth-bottom"><a href="{{ url('login') }}">← Back to sign in</a></div>@endsection

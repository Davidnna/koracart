@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<section class="auth-section"><div class="auth-card"><span class="eyebrow">Account recovery</span><h1>Forgot your password?</h1><p class="muted">Enter your account email and we will send a password reset link.</p><form method="POST" action="{{ route('password.email') }}">@csrf<label>Email address<input type="email" name="email" value="{{ old('email') }}" required autofocus></label><button class="button button-primary button-block">Send reset link</button></form><p class="auth-switch"><a href="{{ route('login') }}">Return to sign in</a></p></div></section>
@endsection

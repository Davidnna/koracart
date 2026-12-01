@extends('layouts.app')
@section('title', 'Sign in')
@section('content')
<section class="auth-section"><div class="auth-card"><span class="eyebrow">Welcome back</span><h1>Sign in to KoraCart</h1><p class="muted">Pick up where you left off.</p><form method="POST" action="{{ route('login.store') }}">@csrf<label>Email address<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><div class="forgot-link"><a href="{{ route('password.request') }}">Forgot password?</a></div><label class="checkbox-row"><input type="checkbox" name="remember" value="1"> Keep me signed in</label><button class="button button-primary button-block">Sign in</button></form><p class="auth-switch">New to KoraCart? <a href="{{ route('register') }}">Create an account</a></p></div></section>
@endsection

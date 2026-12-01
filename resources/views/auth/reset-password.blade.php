@extends('layouts.app')
@section('title', 'Choose a new password')
@section('content')
<section class="auth-section"><div class="auth-card"><span class="eyebrow">Account recovery</span><h1>Choose a new password</h1><form method="POST" action="{{ route('password.update') }}">@csrf<input type="hidden" name="token" value="{{ $token }}"><label>Email address<input type="email" name="email" value="{{ old('email', $email) }}" required></label><label>New password<input type="password" name="password" required autocomplete="new-password"></label><label>Confirm new password<input type="password" name="password_confirmation" required autocomplete="new-password"></label><button class="button button-primary button-block">Reset password</button></form></div></section>
@endsection

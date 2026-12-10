@extends('layouts.app')
@section('title', 'Log in | Job and Internship')
@section('content')
<section class="auth-page"><div class="auth-card">
    <header class="auth-heading"><span class="auth-kicker">WELCOME BACK</span><h1>Sign in</h1><p>Continue your job search or manage your hiring.</p></header>
    <form method="post" action="{{ route('login.store') }}" class="auth-form">@csrf
        <p><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required autofocus></p>
        <p><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></p>
        <p><label><input type="checkbox" name="remember" value="1"> Remember me</label></p>
        <button class="auth-submit" type="submit">Sign in <span>→</span></button>
    </form>
    <p class="auth-switch">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div><aside class="auth-aside"><div class="aside-content"><span class="aside-label">YOUR NEXT STEP</span><h2>Find work that moves you forward.</h2><p>Explore opportunities, keep your applications organized, and connect with employers.</p><div class="aside-points"><span>✓ &nbsp; Search jobs and internships</span><span>✓ &nbsp; Save roles and track applications</span><span>✓ &nbsp; Build a shareable resume</span></div></div></aside></section>
@endsection

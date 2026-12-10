@extends('layouts.app')
@section('title', 'Create an account | Job and Internship')
@section('content')
<section class="auth-page"><div class="auth-card">
    <header class="auth-heading"><span class="auth-kicker">GET STARTED</span><h1>Create an account</h1><p>Join as a student or create a company account.</p></header>
    <form method="post" action="{{ route('register.store') }}" class="auth-form">@csrf
        <p><label for="name">Name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></p>
        <p><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></p>
        <p><label for="role">Account type</label><select id="role" name="role" required><option value="student" @selected(old('role', request('role')) === 'student')>Student</option><option value="company" @selected(old('role', request('role')) === 'company')>Company / Employer</option></select></p>
        <p><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="new-password" minlength="8"></p>
        <p><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></p>
        <button class="auth-submit" type="submit">Create account <span>→</span></button>
    </form>
    <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
</div><aside class="auth-aside"><div class="aside-content"><span class="aside-label">A BETTER WAY TO CONNECT</span><h2>Good opportunities start here.</h2><p>Students can discover roles and employers can reach qualified candidates in one place.</p></div></aside></section>
@endsection

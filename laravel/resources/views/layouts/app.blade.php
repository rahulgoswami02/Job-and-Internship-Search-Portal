<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Job and Internship')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
</head>
<body>
<nav class="site-nav">
    <div class="nav-left">
        <a class="brand-mark" href="{{ route('home') }}">Job and Internship</a>
        <a class="nav-item" href="{{ route('home') }}">Home</a>
        <a class="nav-item" href="{{ route('reviews') }}">Company reviews</a>
        <a class="nav-item" href="{{ route('salary-guide') }}">Salary guide</a>
        <a class="nav-item" href="{{ route('jobs.index') }}">Find jobs</a>
        <a class="nav-item" href="{{ route('jobs.index', ['type' => 'Internship']) }}">Internships</a>
        @auth
            @if(auth()->user()->role === 'student')
                <details class="nav-tools-menu"><summary>Resume tools <span aria-hidden="true">⌄</span></summary><div class="nav-tools-dropdown"><a href="{{ route('resume') }}">Resume builder</a><a href="{{ route('resume') }}#resume-checker">Resume checker</a></div></details>
            @endif
        @endauth
    </div>
    <div class="nav-right">
        @auth
            <a class="nav-icon-link" href="{{ route('saved-jobs') }}" aria-label="Saved jobs" title="Saved jobs"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.75A1.75 1.75 0 0 1 7.75 2h8.5A1.75 1.75 0 0 1 18 3.75V22l-6-3.7L6 22V3.75Z"/></svg></a>
            <a class="nav-icon-link" href="{{ route('messages.index') }}" aria-label="Messages" title="Messages"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4.5h18v13H9l-6 4v-17Zm4 4h10v1.7H7V8.5Zm0 4h7v1.7H7v-1.7Z"/></svg>@if($unreadMessageCount)<span class="nav-badge">{{ $unreadMessageCount }}</span>@endif</a>
            <a class="nav-icon-link" href="{{ route('notifications') }}" aria-label="Notifications" title="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 11h4a2 2 0 0 1-4 0Z"/></svg>@if($unreadNotificationCount)<span class="nav-badge">{{ $unreadNotificationCount }}</span>@endif</a>
            <details class="account-menu">
                <summary aria-label="Open account menu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-5 0-8 2.5-8 5.5V22h16v-2.5c0-3-3-5.5-8-5.5Z"/></svg></summary>
                <div class="account-dropdown">
                    <strong class="account-email">{{ auth()->user()->email }}</strong>
                    <a href="{{ route('dashboard') }}">{{ auth()->user()->role === 'company' ? 'Company dashboard' : 'Student dashboard' }}</a>
                    @if(auth()->user()->is_admin)<a href="{{ route('admin.dashboard') }}">Portal administration</a>@endif
                    <a href="{{ route('profile.edit') }}">Profile</a>
                    @if(auth()->user()->role === 'student')<a href="{{ route('resume') }}">Resume builder and checker</a>@endif
                    <a href="{{ route('hidden-jobs') }}">Hidden jobs</a>
                    <a href="{{ route('account.show', 'matching') }}">Matching data</a>
                    <a href="{{ route('account.show', 'settings') }}">Settings</a>
                    <a href="{{ route('account.show', 'language') }}">Country and language <small>{{ session('site_country', 'IN') }} · {{ session('site_language', 'en') }}</small></a>
                    <a href="{{ route('account.show', 'help') }}">Help</a>
                    <a href="{{ route('account.show', 'privacy') }}">Privacy center</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
                </div>
            </details>
        @else
            <a class="nav-item" href="{{ route('login') }}">Login</a>
            <a class="nav-register" href="{{ route('register', ['role' => 'company']) }}">Employers / Post Job</a>
        @endauth
    </div>
</nav>
<main class="page-main">
    @if(session('success'))<div class="alert alert-success mt-3" role="status">{{ session('success') }}</div>@endif
    @if(session('info'))<div class="alert alert-info mt-3" role="status">{{ session('info') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger mt-3" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="site-footer">Job and Internship · Find jobs, internships and opportunities</footer>
<script src="{{ asset('js/features.js') }}"></script>
</body>
</html>

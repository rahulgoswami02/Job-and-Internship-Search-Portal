@extends('layouts.app')
@section('content')
<section class="account-page-card"><span class="auth-kicker">ACCOUNT</span><h1>{{ $page['title'] }}</h1><p class="account-intro">{{ $page['intro'] }}</p>
    @if($slug === 'language')
        <form method="post" action="{{ route('account.update', $slug) }}" class="account-preference-form">@csrf
            <label for="country">Country</label><select id="country" name="country"><option value="IN" @selected($country === 'IN')>India</option><option value="US" @selected($country === 'US')>United States</option><option value="GB" @selected($country === 'GB')>United Kingdom</option></select>
            <label for="language">Language</label><select id="language" name="language"><option value="en" @selected($language === 'en')>English</option><option value="hi" @selected($language === 'hi')>Hindi</option></select>
            <button class="btn-find" type="submit">{{ $page['action'] }}</button>
        </form>
    @else<a class="apply-button" href="{{ route($page['route']) }}">{{ $page['action'] }}</a>@endif
</section>
@endsection

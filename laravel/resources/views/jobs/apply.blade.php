@extends('layouts.app')
@section('content')
<div class="form-wrap"><h1>Apply for {{ $job->title }}</h1>
    @if($job->is_demo)<div class="alert alert-warning">This is a sample listing. Your application is a simulation and will not be sent to a real employer.</div>@endif
    <form method="post" action="{{ route('jobs.apply.store', $job) }}" class="auth-form">@csrf
        <p><label for="cover_letter">Cover letter (optional)</label><textarea id="cover_letter" name="cover_letter" rows="6" maxlength="10000">{{ old('cover_letter') }}</textarea></p>
        <button class="auth-submit" type="submit">Submit application</button>
    </form>
</div>
@endsection

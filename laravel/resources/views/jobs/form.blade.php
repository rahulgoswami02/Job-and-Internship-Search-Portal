@extends('layouts.app')
@section('title', ($job->exists ? 'Edit' : 'Post').' opportunity')
@section('content')
<div class="form-wrap"><h1>{{ $job->exists ? 'Edit opportunity' : 'Post a job or internship' }}</h1>
<form method="post" action="{{ $job->exists ? route('company.jobs.update', $job) : route('company.jobs.store') }}" class="auth-form">
    @csrf @if($job->exists)@method('PUT')@endif
    <p><label for="title">Title</label><input id="title" name="title" required maxlength="160" value="{{ old('title', $job->title) }}"></p>
    <p><label for="job_type">Type</label><select id="job_type" name="job_type" required><option value="Job" @selected(old('job_type', $job->job_type ?: 'Job') === 'Job')>Job</option><option value="Internship" @selected(old('job_type', $job->job_type) === 'Internship')>Internship</option></select></p>
    <p><label for="description">Description</label><textarea id="description" name="description" rows="5" required>{{ old('description', $job->description) }}</textarea></p>
    <p><label for="requirements">Requirements</label><textarea id="requirements" name="requirements" rows="3">{{ old('requirements', $job->requirements) }}</textarea></p>
    <p><label for="skills_required">Skills required</label><input id="skills_required" name="skills_required" maxlength="250" value="{{ old('skills_required', $job->skills_required) }}"></p>
    <p><label for="business_unit">Business unit</label><input id="business_unit" name="business_unit" maxlength="160" value="{{ old('business_unit', $job->business_unit) }}"></p>
    <p><label for="job_role">Job role</label><input id="job_role" name="job_role" maxlength="160" value="{{ old('job_role', $job->job_role) }}"></p>
    <p><label for="external_apply_url">Official application URL</label><input id="external_apply_url" name="external_apply_url" type="url" maxlength="255" value="{{ old('external_apply_url', $job->external_apply_url) }}" placeholder="https://company.example/careers"></p>
    <p><label for="location">Location</label><input id="location" name="location" required maxlength="120" value="{{ old('location', $job->location) }}"></p>
    <p><label for="salary">Salary</label><input id="salary" name="salary" maxlength="80" value="{{ old('salary', $job->salary) }}"></p>
    <p><label for="last_date">Last date</label><input id="last_date" name="last_date" type="date" min="{{ today()->toDateString() }}" value="{{ old('last_date', $job->last_date?->format('Y-m-d')) }}"></p>
    <p><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $job->exists ? $job->is_active : true))> Published and accepting applications</label></p>
    <button class="auth-submit" type="submit">{{ $job->exists ? 'Save changes' : 'Post opportunity' }}</button>
</form></div>
@endsection

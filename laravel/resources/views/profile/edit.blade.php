@extends('layouts.app')
@section('content')
<div class="form-wrap"><h1>Edit profile</h1>
<form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="auth-form">@csrf @method('PUT')
    <p><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required></p>
    @if(auth()->user()->role === 'company')
        <p><label for="company_name">Company name</label><input id="company_name" name="company_name" value="{{ old('company_name', $profile->company_name) }}" maxlength="160"></p>
        <p><label for="website">Website</label><input id="website" name="website" type="url" value="{{ old('website', $profile->website) }}"></p>
        <p><label for="company_logo">Company logo (JPG, PNG, or WebP; max 5 MB)</label><input id="company_logo" name="company_logo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></p>
        @if($profile->company_logo_path)<p><img class="profile-company-logo-preview" src="{{ Storage::disk('public')->url($profile->company_logo_path) }}" alt="Current company logo"></p>@endif
        <p><label for="ceo_name">CEO name</label><input id="ceo_name" name="ceo_name" value="{{ old('ceo_name', $profile->ceo_name) }}" maxlength="160"></p>
        <p><label for="ceo_approval_rating">CEO approval rating (0–100%)</label><input id="ceo_approval_rating" name="ceo_approval_rating" type="number" min="0" max="100" value="{{ old('ceo_approval_rating', $profile->ceo_approval_rating) }}"></p>
        <p><label for="founded_year">Founded year</label><input id="founded_year" name="founded_year" type="number" min="1800" max="{{ now()->year }}" value="{{ old('founded_year', $profile->founded_year) }}"></p>
        <p><label for="company_size">Company size</label><input id="company_size" name="company_size" value="{{ old('company_size', $profile->company_size) }}" maxlength="120" placeholder="e.g. 1,000–5,000 employees"></p>
        <p><label for="annual_revenue">Annual revenue</label><input id="annual_revenue" name="annual_revenue" value="{{ old('annual_revenue', $profile->annual_revenue) }}" maxlength="120" placeholder="e.g. ₹100B–₹500B"></p>
        <p><label for="industry">Industry</label><input id="industry" name="industry" value="{{ old('industry', $profile->industry) }}" maxlength="160"></p>
    @endif
    <p><label for="full_name">{{ auth()->user()->role === 'company' ? 'Contact name' : 'Full name' }}</label><input id="full_name" name="full_name" value="{{ old('full_name', $profile->full_name) }}" maxlength="120"></p>
    <p><label for="headline">Professional headline</label><input id="headline" name="headline" value="{{ old('headline', $profile->headline) }}" maxlength="160"></p>
    <p><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $profile->phone) }}" maxlength="20"></p>
    <p><label for="location">City and location</label><input id="location" name="location" value="{{ old('location', $profile->location) }}" maxlength="120"></p>
    <p><label for="summary">Professional summary</label><textarea id="summary" name="summary" rows="4">{{ old('summary', $profile->summary) }}</textarea></p>
    <p><label for="education">Education</label><input id="education" name="education" value="{{ old('education', $profile->education) }}" maxlength="180"></p>
    <p><label for="experience">Work experience</label><textarea id="experience" name="experience" rows="4">{{ old('experience', $profile->experience) }}</textarea></p>
    <p><label for="projects">Projects</label><textarea id="projects" name="projects" rows="4">{{ old('projects', $profile->projects) }}</textarea></p>
    <p><label for="skills">Skills</label><textarea id="skills" name="skills" rows="3">{{ old('skills', $profile->skills) }}</textarea></p>
    <p><label for="resume">Upload resume (PDF, DOC, or DOCX; max 10 MB)</label><input id="resume" name="resume" type="file" accept=".pdf,.doc,.docx"></p>
    @if($profile->resume_path)<p><a href="{{ Storage::disk('public')->url($profile->resume_path) }}" target="_blank" rel="noopener">View uploaded resume</a></p>@endif
    <button class="auth-submit" type="submit">Save profile</button>
</form></div>
@endsection

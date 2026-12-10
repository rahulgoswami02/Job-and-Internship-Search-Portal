<article class="job-card {{ !empty($selected) ? 'selected' : '' }}">
    <a class="job-card-link" href="{{ route('jobs.show', $job) }}">
        <div class="job-card-main">
            @if(!empty($selected))<span class="easy-label">A fresh opportunity</span>@endif
            @if($job->is_demo)<span class="demo-label">Sample listing</span>@endif
            <h3>{{ $job->title }}</h3>
            <p class="company-name">{{ $job->company->profile?->company_name ?: $job->company->name }}</p>
            <p class="job-location">{{ $job->location }}</p>
            <p class="job-posted">Posted {{ $job->created_at->format('M j, Y') }}</p>
            @if($job->last_date)<p class="job-deadline">Registration closes {{ $job->last_date->format('M j, Y') }}</p>@endif
            @if($job->salary)<span class="salary-chip">{{ $job->salary }}</span>@endif <span class="type-chip">{{ $job->job_type }}</span>
        </div>
    </a>
    <div class="job-card-actions">
        @auth
            @if(auth()->user()->role === 'student')
                <div class="job-apply-actions">
                    <a class="apply-button" href="{{ route('jobs.apply', $job) }}">Apply now</a>
                    <a class="secondary-action" href="{{ route('jobs.skills', $job) }}">Check skills</a>
                </div>
            @endif
            <form method="post" action="{{ route('jobs.save', $job) }}">@csrf<input type="hidden" name="next" value="{{ request()->fullUrl() }}"><button type="submit" title="Save job" aria-label="Save job" class="{{ in_array($job->id, $savedIds ?? []) ? 'is-saved' : '' }}">{{ in_array($job->id, $savedIds ?? []) ? '★' : '☆' }}</button></form>
            <form method="post" action="{{ route('jobs.hide', $job) }}">@csrf<input type="hidden" name="next" value="{{ request()->fullUrl() }}"><button type="submit" title="{{ in_array($job->id, $hiddenIds ?? []) ? 'Show this job again' : 'Not interested' }}" aria-label="{{ in_array($job->id, $hiddenIds ?? []) ? 'Show this job again' : 'Not interested' }}">{{ in_array($job->id, $hiddenIds ?? []) ? '↶' : '⊖' }}</button></form>
        @else
            <div class="job-apply-actions">
                <a class="apply-button" href="{{ route('login') }}">Apply now</a>
                <a class="secondary-action" href="{{ route('jobs.skills', $job) }}">Check skills</a>
            </div>
        @endauth
    </div>
</article>

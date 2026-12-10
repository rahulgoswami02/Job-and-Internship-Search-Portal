<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\CompanyQuestion;
use App\Models\CompanyReview;
use App\Models\Conversation;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JobPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_search_combines_keyword_location_and_type_filters(): void
    {
        $company = $this->company();
        $matching = $this->job($company);
        $this->job($company, ['title' => 'Python Developer', 'location' => 'Mumbai']);
        $this->job($company, ['title' => 'Django Intern', 'job_type' => 'Internship']);
        $this->job($company, ['title' => 'Archived Engineer', 'is_active' => false]);

        $response = $this->get(route('jobs.index', ['q' => 'Python Django', 'location' => 'Bengaluru', 'type' => 'Job']))
            ->assertOk();

        $this->assertSame([$matching->id], $response->viewData('jobs')->getCollection()->pluck('id')->all());
        $this->assertSame(1, $response->viewData('matchCount'));
    }

    public function test_student_application_is_saved_once_and_demo_notice_is_explicit(): void
    {
        $company = $this->company();
        $job = $this->job($company, ['is_demo' => true]);
        $student = $this->student();
        $this->actingAs($student);

        $this->get(route('jobs.apply', $job))->assertOk()->assertSee('will not be sent to a real employer');
        $this->post(route('jobs.apply.store', $job), ['cover_letter' => 'I am interested.'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Demo application saved; it was not sent to a real employer.');
        $this->post(route('jobs.apply.store', $job), ['cover_letter' => 'Duplicate'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('info');

        $this->assertSame(1, Application::where('job_id', $job->id)->where('student_id', $student->id)->count());
    }

    public function test_expired_jobs_are_not_available_for_applications(): void
    {
        $job = $this->job($this->company(), ['last_date' => today()->subDay()]);

        $this->actingAs($this->student())->get(route('jobs.apply', $job))->assertNotFound();
    }

    public function test_skill_check_compares_profile_skills_and_links_learning_searches(): void
    {
        $job = $this->job($this->company(), ['skills_required' => 'Python, SQL, Tableau']);
        $student = $this->student();
        $student->profile()->update(['skills' => " python , SQL\nExcel "]);

        $this->actingAs($student)
            ->get(route('jobs.skills', $job))
            ->assertOk()
            ->assertViewHas('matchedSkills', ['Python', 'SQL'])
            ->assertViewHas('missingSkills', ['Tableau'])
            ->assertViewHas('matchPercentage', 67)
            ->assertSee('https://www.google.com/search?q=Tableau+online+course', false)
            ->assertSee('https://www.google.com/search?q=Tableau+certificate', false);

        $skillCheckUrl = route('jobs.skills', $job);
        $this->get(route('jobs.index'))->assertSee($skillCheckUrl);
        $this->get(route('jobs.show', $job))->assertSee($skillCheckUrl);
        $this->get(route('home'))->assertSee($skillCheckUrl);
    }

    public function test_skill_check_handles_jobs_without_required_skills(): void
    {
        $job = $this->job($this->company(), ['skills_required' => '']);

        $this->actingAs($this->student())
            ->get(route('jobs.skills', $job))
            ->assertOk()
            ->assertViewHas('matchPercentage', null)
            ->assertSee('No required skills listed');
    }

    public function test_skill_check_requires_a_student_profile(): void
    {
        $job = $this->job($this->company());

        $this->get(route('jobs.skills', $job))->assertRedirect(route('login'));
        $this->actingAs($this->company())->get(route('jobs.skills', $job))->assertForbidden();
    }

    public function test_registration_creates_role_and_profile(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Example Employer',
            'email' => 'employer@example.test',
            'role' => 'company',
            'password' => 'valid-password-123',
            'password_confirmation' => 'valid-password-123',
        ])->assertRedirect(route('dashboard'));

        $user = User::where('email', 'employer@example.test')->firstOrFail();
        $this->assertSame('company', $user->role);
        $this->assertSame('Example Employer', $user->profile->company_name);
    }

    public function test_company_status_update_notifies_the_student(): void
    {
        $company = $this->company();
        $student = $this->student();
        $job = $this->job($company);
        $application = Application::create(['job_id' => $job->id, 'student_id' => $student->id]);

        $this->actingAs($company)->post(route('company.applications.status', $application), ['status' => 'Shortlisted'])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('applications', ['id' => $application->id, 'status' => 'Shortlisted']);
        $this->assertDatabaseHas('application_notifications', [
            'recipient_id' => $student->id,
            'application_id' => $application->id,
            'is_read' => false,
        ]);
    }

    public function test_portal_administration_is_restricted_to_promoted_accounts(): void
    {
        $this->actingAs($this->student())->get(route('admin.dashboard'))->assertForbidden();

        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Portal administration');
    }

    public function test_company_can_post_and_manage_its_opportunity(): void
    {
        $company = $this->company();

        $this->actingAs($company)->post(route('company.jobs.store'), [
            'title' => 'Laravel Developer',
            'job_type' => 'Job',
            'description' => 'Build web applications.',
            'requirements' => 'PHP experience',
            'skills_required' => 'PHP, Laravel',
            'location' => 'Bengaluru',
            'salary' => '₹8 LPA',
            'is_active' => '1',
        ])->assertRedirect(route('dashboard'));

        $job = Job::where('title', 'Laravel Developer')->firstOrFail();
        $this->assertSame($company->id, $job->company_id);

        $otherCompany = $this->company();
        $this->actingAs($otherCompany)->get(route('company.jobs.edit', $job))->assertNotFound();
    }

    public function test_hidden_jobs_can_be_restored_and_reviews_cannot_be_duplicated(): void
    {
        $company = $this->company();
        $job = $this->job($company);
        $student = $this->student();
        $this->actingAs($student);

        $this->post(route('jobs.hide', $job))->assertRedirect(route('home'));
        $this->assertSame(1, $student->hiddenJobs()->count());
        $this->post(route('jobs.hide', $job))->assertRedirect(route('home'));
        $this->assertSame(0, $student->fresh()->hiddenJobs()->count());

        $review = [
            'company_id' => $company->id,
            'rating' => 5,
            'title' => 'Great experience',
            'body' => 'Clear communication and a helpful team.',
            'work_life_balance' => 4,
            'pay_benefits' => 5,
            'job_security_advancement' => 4,
            'management' => 5,
            'culture' => 5,
        ];
        $this->post(route('reviews.store'), $review)->assertRedirect(route('reviews', ['company' => $company->id, 'tab' => 'reviews']));
        $this->post(route('reviews.store'), $review)->assertSessionHasErrors('company_id');
        $this->assertSame(1, CompanyReview::where('reviewer_id', $student->id)->count());
    }

    public function test_company_review_ratings_and_reactions_are_saved_and_toggleable(): void
    {
        $company = $this->company();
        $reviewer = $this->student();
        $voter = $this->student();
        $reviewData = [
            'company_id' => $company->id,
            'rating' => 4,
            'title' => 'Supportive team',
            'body' => 'Good people and a healthy pace.',
            'work_life_balance' => 5,
            'pay_benefits' => 3,
            'job_security_advancement' => 4,
            'management' => 4,
            'culture' => 5,
        ];

        $this->actingAs($reviewer)->post(route('reviews.store'), $reviewData)
            ->assertRedirect(route('reviews', ['company' => $company->id, 'tab' => 'reviews']));
        $review = CompanyReview::firstOrFail();
        $this->assertSame(5, $review->work_life_balance);
        $this->assertSame(3, $review->pay_benefits);

        $this->actingAs($voter)->post(route('reviews.vote', $review), ['vote' => 1])->assertRedirect();
        $this->assertDatabaseHas('company_review_votes', ['company_review_id' => $review->id, 'user_id' => $voter->id, 'vote' => 1]);
        $this->post(route('reviews.vote', $review), ['vote' => -1])->assertRedirect();
        $this->assertDatabaseHas('company_review_votes', ['company_review_id' => $review->id, 'user_id' => $voter->id, 'vote' => -1]);
        $this->post(route('reviews.vote', $review), ['vote' => -1])->assertRedirect();
        $this->assertDatabaseMissing('company_review_votes', ['company_review_id' => $review->id, 'user_id' => $voter->id]);

        $this->get(route('reviews', ['company' => $company->id, 'review_sort' => 'newest']))
            ->assertOk()
            ->assertSee('Supportive team')
            ->assertSee('Work-life balance')
            ->assertSee('Pay and benefits')
            ->assertSee('Detailed ratings');
    }

    public function test_company_questions_accept_answers_and_support_keyword_search(): void
    {
        $company = $this->company();
        $asker = $this->student();
        $answerer = $this->student();
        $this->actingAs($asker)->post(route('reviews.questions.store', $company), [
            'title' => 'How is the interview process?',
            'body' => 'How many interview rounds should I expect?',
        ])->assertRedirect();
        $question = CompanyQuestion::firstOrFail();

        $this->actingAs($answerer)->post(route('reviews.answers.store', $question), [
            'body' => 'There are usually two rounds.',
        ])->assertRedirect();

        $this->get(route('reviews', ['company' => $company->id, 'question_q' => 'interview']))
            ->assertOk()
            ->assertSee('How is the interview process?')
            ->assertSee('There are usually two rounds.')
            ->assertSee('1 answer');
        $this->get(route('reviews', ['company' => $company->id, 'question_q' => 'unmatched']))
            ->assertDontSee('How is the interview process?');
    }

    public function test_company_snapshot_metadata_and_company_job_filters_render(): void
    {
        Storage::fake('public');
        $company = $this->company();
        $company->profile()->update([
            'ceo_name' => 'Asha Example',
            'ceo_approval_rating' => 78,
            'founded_year' => 2001,
            'company_size' => '1,000–5,000 employees',
            'annual_revenue' => '₹100B–₹500B',
            'industry' => 'Financial services',
            'location' => 'Mumbai',
            'website' => 'https://example.test/careers',
            'company_logo_path' => UploadedFile::fake()->image('logo.png')->store('company-logos', 'public'),
        ]);
        $job = $this->job($company, [
            'title' => 'Senior Analyst',
            'location' => 'Mumbai',
            'business_unit' => 'Data',
            'job_role' => 'Analytics',
            'external_apply_url' => 'https://example.test/apply',
            'description' => 'Analyze product data.',
        ]);
        $this->job($company, ['title' => 'Designer', 'location' => 'Delhi']);

        $response = $this->get(route('reviews', [
            'company' => $company->id,
            'job_title' => 'Analyst',
            'job_location' => 'Mumbai',
        ]))->assertOk()
            ->assertSee('Asha Example')
            ->assertSee('78%')
            ->assertSee('2001')
            ->assertSee('Financial services')
            ->assertSee('Senior Analyst')
            ->assertSee('Data')
            ->assertSee('Analytics')
            ->assertSee('https://example.test/apply');

        $this->assertSame([$job->id], $response->viewData('selectedJobs')->getCollection()->pluck('id')->all());
    }

    public function test_company_can_update_snapshot_facts_and_upload_a_logo(): void
    {
        Storage::fake('public');
        $company = $this->company();

        $this->actingAs($company)->put(route('profile.update'), [
            'email' => $company->email,
            'company_name' => 'Updated Studio',
            'website' => 'https://updated.example.test',
            'ceo_name' => 'Taylor Example',
            'ceo_approval_rating' => 82,
            'founded_year' => 2005,
            'company_size' => '500–1,000 employees',
            'annual_revenue' => '₹20B',
            'industry' => 'Technology',
            'location' => 'Pune',
            'company_logo' => UploadedFile::fake()->image('company.png'),
        ])->assertRedirect(route('profile.edit'));

        $profile = $company->fresh()->profile;
        $this->assertSame('Updated Studio', $profile->company_name);
        $this->assertSame('Taylor Example', $profile->ceo_name);
        $this->assertSame(82, $profile->ceo_approval_rating);
        Storage::disk('public')->assertExists($profile->company_logo_path);
    }

    public function test_profile_can_update_email_and_upload_a_resume(): void
    {
        Storage::fake('public');
        $student = $this->student();

        $this->actingAs($student)->put(route('profile.update'), [
            'email' => 'updated-student@example.test',
            'full_name' => 'Updated Student',
            'resume' => UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', ['id' => $student->id, 'email' => 'updated-student@example.test']);
        $this->assertSame('Updated Student', $student->fresh()->profile->full_name);
        Storage::disk('public')->assertExists($student->fresh()->profile->resume_path);
    }

    public function test_employer_conversation_marks_incoming_messages_read(): void
    {
        $company = $this->company();
        $job = $this->job($company);
        $student = $this->student();

        $this->actingAs($student)->post(route('messages.start.store', $job), ['body' => 'Is this role still open?'])
            ->assertRedirect();
        $conversation = Conversation::firstOrFail();
        $message = $conversation->messages()->firstOrFail();
        $this->assertNull($message->read_at);

        $this->actingAs($company)->get(route('messages.show', $conversation))
            ->assertOk()
            ->assertSee('Is this role still open?');
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_demo_listing_command_is_repeatable_and_keeps_target_count(): void
    {
        $this->artisan('portal:seed-demo-jobs', ['--count' => 5])->assertSuccessful();
        $this->artisan('portal:seed-demo-jobs', ['--count' => 5])->assertSuccessful();

        $this->assertSame(5, Job::where('is_demo', true)->count());
    }

    private function company(): User
    {
        $company = User::factory()->create(['role' => 'company']);
        $company->profile()->create(['company_name' => 'Example Studio']);

        return $company;
    }

    private function student(): User
    {
        $student = User::factory()->create(['role' => 'student']);
        $student->profile()->create(['full_name' => $student->name]);

        return $student;
    }

    private function job(User $company, array $overrides = []): Job
    {
        return $company->jobs()->create(array_merge([
            'title' => 'Junior Engineer',
            'job_type' => 'Job',
            'description' => 'Build software for customers.',
            'skills_required' => 'Python, Django',
            'location' => 'Bengaluru',
            'is_active' => true,
        ], $overrides));
    }
}

<?php

namespace Tests\Feature\JobApplications;

use App\Enums\JobApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IncomingApplicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_change_status_on_the_details_page(): void
    {
        $employer = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $job = $employer->companies()->create(['name' => 'Acme'])
            ->jobs()->create([
                'title' => 'PHP Developer',
                'description' => 'Develop applications.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ]);
        $application = $candidate->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'I would like to apply.',
        ]);

        $page = Livewire::actingAs($employer)
            ->test('pages::incoming-applications.show', ['application' => $application]);

        $page->assertSee('In Review')
            ->call('changeStatus', 'in_review')
            ->assertHasNoErrors()
            ->assertSee('Interview');

        $this->assertSame(JobApplicationStatus::InReview, $application->refresh()->status);

        $page->call('changeStatus', 'in_review')->assertHasErrors(['status']);
        $page->call('changeStatus', 'unknown')->assertHasErrors(['status']);

        $this->assertSame(JobApplicationStatus::InReview, $application->refresh()->status);
    }

    public function test_employer_sees_only_applications_for_own_jobs(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create(['name' => 'Own Candidate']);
        $otherCandidate = User::factory()->employee()->create(['name' => 'Other Candidate']);

        $ownJob = $employer->companies()->create(['name' => 'Own Company'])
            ->jobs()->create([
                'title' => 'Own Job',
                'description' => 'Description',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ]);

        $otherJob = $otherEmployer->companies()->create(['name' => 'Other Company'])
            ->jobs()->create([
                'title' => 'Other Job',
                'description' => 'Description',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ]);

        $candidate->jobApplications()->create([
            'job_id' => $ownJob->id,
            'cover_letter' => 'Own application',
        ]);

        $otherCandidate->jobApplications()->create([
            'job_id' => $otherJob->id,
            'cover_letter' => 'Other application',
        ]);

        $this->actingAs($employer)
            ->get(route('incoming-applications.index'))
            ->assertOk()
            ->assertSee('Own Candidate')
            ->assertSee('Own Job')
            ->assertDontSee('Other Candidate')
            ->assertDontSee('Other Job');
    }

    public function test_guest_and_employee_cannot_open_incoming_applications(): void
    {
        $this->get(route('incoming-applications.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->employee()->create())
            ->get(route('incoming-applications.index'))
            ->assertForbidden();
    }

    public function test_unverified_employer_must_verify_email(): void
    {
        $employer = User::factory()->employer()->unverified()->create();

        $this->actingAs($employer)
            ->get(route('incoming-applications.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_employer_can_open_own_application_but_not_another_employers_application(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();

        $ownJob = $employer->companies()->create(['name' => 'Own Company'])
            ->jobs()->create([
                'title' => 'Own Job',
                'description' => 'Description',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ]);

        $otherJob = $otherEmployer->companies()->create(['name' => 'Other Company'])
            ->jobs()->create([
                'title' => 'Other Job',
                'description' => 'Description',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
            ]);

        $ownApplication = $candidate->jobApplications()->create([
            'job_id' => $ownJob->id,
            'cover_letter' => 'My own cover letter',
        ]);

        $otherApplication = $candidate->jobApplications()->create([
            'job_id' => $otherJob->id,
            'cover_letter' => 'Private cover letter',
        ]);

        $this->actingAs($employer)
            ->get(route('incoming-applications.show', $ownApplication))
            ->assertOk()
            ->assertSee('My own cover letter');

        $this->get(route('incoming-applications.show', $otherApplication))
            ->assertNotFound()
            ->assertDontSee('Private cover letter');
    }
}

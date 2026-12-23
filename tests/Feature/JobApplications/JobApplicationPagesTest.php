<?php

namespace Tests\Feature\JobApplications;

use App\Actions\JobApplication\UpdateJobApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class JobApplicationPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_action_and_cannot_submit(): void
    {
        $job = $this->createJob();

        $this->get(route('careers.show', $job))
            ->assertOk()
            ->assertSee('Log in to apply');

        Livewire::test('pages::careers.show', ['job' => $job])
            ->set('cover_letter', 'I would like to apply.')
            ->call('apply')
            ->assertForbidden();

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_employee_submits_and_sees_own_application(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();

        Livewire::actingAs($employee)
            ->test('pages::careers.show', ['job' => $job])
            ->set('cover_letter', 'I have worked with Laravel.')
            ->call('apply')
            ->assertHasNoErrors();

        $application = $employee->jobApplications()->firstOrFail();

        $this->actingAs($employee)
            ->get(route('applications.index'))
            ->assertOk()
            ->assertSee('PHP Developer');

        $this->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('I have worked with Laravel.')
            ->assertSee('Submitted');

        $this->get(route('careers.show', $job))
            ->assertSee('You have already applied for this job.');
    }

    public function test_other_employee_cannot_view_an_application(): void
    {
        $job = $this->createJob();
        $owner = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();
        $application = $owner->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'Private letter.',
        ]);

        $this->actingAs($other)
            ->get(route('applications.show', $application))
            ->assertNotFound();

        $this->get(route('applications.index'))
            ->assertSee('No applications yet')
            ->assertDontSee(route('applications.show', $application));
    }

    public function test_employer_cannot_open_employee_application_pages_or_submit(): void
    {
        $job = $this->createJob();
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)
            ->get(route('applications.index'))
            ->assertForbidden();

        Livewire::actingAs($employer)
            ->test('pages::careers.show', ['job' => $job])
            ->set('cover_letter', 'I would like to apply.')
            ->call('apply')
            ->assertForbidden();
    }

    public function test_closed_job_cannot_receive_an_application_after_page_was_opened(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $component = Livewire::actingAs($employee)
            ->test('pages::careers.show', ['job' => $job])
            ->set('cover_letter', 'I would like to apply.');

        $job->update(['status' => JobStatus::Closed]);

        $component->call('apply')->assertForbidden();

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_draft_job_is_not_publicly_available(): void
    {
        $job = $this->createJob();
        $job->update(['status' => JobStatus::Draft]);

        $this->get(route('careers.show', $job))->assertNotFound();
    }

    public function test_cover_letter_is_required_and_limited_on_the_page(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();

        Livewire::actingAs($employee)
            ->test('pages::careers.show', ['job' => $job])
            ->call('apply')
            ->assertHasErrors(['cover_letter' => 'required']);

        Livewire::actingAs($employee)
            ->test('pages::careers.show', ['job' => $job])
            ->set('cover_letter', str_repeat('a', 2001))
            ->call('apply')
            ->assertHasErrors(['cover_letter' => 'max']);

        $this->assertDatabaseCount('job_applications', 0);
    }

    public function test_repeated_submission_from_the_page_is_rejected(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $employee->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'First letter.',
        ]);

        Livewire::actingAs($employee)
            ->test('pages::careers.show', ['job' => $job])
            ->set('cover_letter', 'Another letter.')
            ->call('apply')
            ->assertHasErrors(['cover_letter']);

        $this->assertDatabaseCount('job_applications', 1);
    }

    public function test_unverified_employee_is_sent_to_email_verification_for_private_pages(): void
    {
        $employee = User::factory()->employee()->unverified()->create();

        $this->actingAs($employee)
            ->get(route('applications.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_existing_application_remains_visible_after_job_is_closed(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $application = $employee->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'My original letter.',
        ]);
        $job->update(['status' => JobStatus::Closed]);

        $this->actingAs($employee)
            ->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('My original letter.');
    }

    public function test_employee_sees_the_latest_status_after_employer_review(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $employer = $job->company->user;
        $application = $employee->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'My application.',
        ]);

        app(UpdateJobApplicationStatus::class)->execute(
            $employer,
            $application,
            JobApplicationStatus::InReview,
        );

        $this->actingAs($employee)
            ->get(route('applications.index'))
            ->assertOk()
            ->assertSee('In Review');

        $this->get(route('applications.show', $application))
            ->assertOk()
            ->assertSee('In Review');
    }

    private function createJob(): Job
    {
        $employer = User::factory()->employer()->create();
        $company = $employer->companies()->create(['name' => 'Acme']);

        return $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'published',
        ]);
    }
}

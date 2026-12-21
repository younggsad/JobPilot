<?php

namespace Tests\Feature\JobApplications;

use App\Actions\JobApplication\UpdateJobApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Enums\JobStatus;
use App\Models\JobApplication;
use App\Models\User;
use App\Notifications\JobApplicationStatusChanged;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpdateJobApplicationStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_can_advance_own_application_through_agreed_statuses(): void
    {
        Notification::fake();
        $employer = User::factory()->employer()->create();
        $application = $this->createApplicationFor($employer);
        $action = app(UpdateJobApplicationStatus::class);

        foreach ([JobApplicationStatus::InReview, JobApplicationStatus::Interview, JobApplicationStatus::Offer] as $status) {
            $result = $action->execute($employer, $application, $status);

            $this->assertSame($status, $result->status);
            $this->assertSame($status, $application->refresh()->status);
        }

        Notification::assertSentToTimes($application->user, JobApplicationStatusChanged::class, 3);
        Notification::assertNotSentTo($employer, JobApplicationStatusChanged::class);
    }

    public function test_other_employer_cannot_change_status(): void
    {
        $owner = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $application = $this->createApplicationFor($owner);

        try {
            app(UpdateJobApplicationStatus::class)->execute($otherEmployer, $application, JobApplicationStatus::InReview);
            $this->fail('Another employer changed the application status.');
        } catch (AuthorizationException) {
            $this->assertSame(JobApplicationStatus::Submitted, $application->refresh()->status);
        }
    }

    public function test_employee_and_unverified_employer_cannot_change_status(): void
    {
        $owner = User::factory()->employer()->create();
        $application = $this->createApplicationFor($owner);
        $actors = [
            User::factory()->employee()->create(),
            User::factory()->employer()->unverified()->create(),
        ];

        foreach ($actors as $actor) {
            try {
                app(UpdateJobApplicationStatus::class)->execute($actor, $application, JobApplicationStatus::InReview);
                $this->fail('An unauthorized user changed the application status.');
            } catch (AuthorizationException) {
                $this->assertSame(JobApplicationStatus::Submitted, $application->refresh()->status);
            }
        }
    }

    public function test_invalid_and_repeated_transitions_leave_status_unchanged(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->createApplicationFor($employer);
        $action = app(UpdateJobApplicationStatus::class);

        foreach ([JobApplicationStatus::Submitted, JobApplicationStatus::Offer] as $status) {
            try {
                $action->execute($employer, $application, $status);
                $this->fail('An invalid status transition was accepted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
                $this->assertSame(JobApplicationStatus::Submitted, $application->refresh()->status);
            }
        }

        $action->execute($employer, $application, JobApplicationStatus::Rejected);

        try {
            $action->execute($employer, $application, JobApplicationStatus::InReview);
            $this->fail('A terminal status was changed.');
        } catch (ValidationException) {
            $this->assertSame(JobApplicationStatus::Rejected, $application->refresh()->status);
        }
    }

    public function test_existing_application_can_be_reviewed_after_job_closes(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->createApplicationFor($employer);
        $application->job->update(['status' => JobStatus::Closed]);

        app(UpdateJobApplicationStatus::class)->execute($employer, $application, JobApplicationStatus::InReview);

        $this->assertSame(JobApplicationStatus::InReview, $application->refresh()->status);
    }

    public function test_stale_second_action_is_rejected_after_a_terminal_update(): void
    {
        $employer = User::factory()->employer()->create();
        $application = $this->createApplicationFor($employer);
        $staleApplication = $application->replicate(['id']);
        $staleApplication->id = $application->id;

        $action = app(UpdateJobApplicationStatus::class);
        $action->execute($employer, $application, JobApplicationStatus::Rejected);

        $this->expectException(ValidationException::class);

        $action->execute($employer, $staleApplication, JobApplicationStatus::InReview);
    }

    private function createApplicationFor(User $employer): JobApplication
    {
        $job = $employer->companies()->create(['name' => 'Acme'])
            ->jobs()->create([
                'title' => 'PHP Developer',
                'description' => 'Develop applications.',
                'employment_type' => 'full_time',
                'workplace_type' => 'remote',
                'status' => JobStatus::Published,
            ]);

        return User::factory()->employee()->create()
            ->jobApplications()->create([
                'job_id' => $job->id,
                'cover_letter' => 'I would like to apply.',
            ]);
    }
}

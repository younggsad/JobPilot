<?php

namespace Tests\Feature\JobApplications;

use App\Actions\JobApplication\SubmitJobApplication;
use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use App\Notifications\JobApplicationSubmitted;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SubmitJobApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_submit_once_for_a_published_job(): void
    {
        Notification::fake();
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();

        $application = app(SubmitJobApplication::class)->execute($employee, $job, 'I would like to apply.');

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'user_id' => $employee->id,
            'job_id' => $job->id,
            'cover_letter' => 'I would like to apply.',
            'status' => 'submitted',
        ]);

        try {
            app(SubmitJobApplication::class)->execute($employee, $job, 'Another letter.');
            $this->fail('A duplicate application was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cover_letter', $exception->errors());
        }

        $this->assertDatabaseCount('job_applications', 1);
        Notification::assertSentToTimes($job->company->user, JobApplicationSubmitted::class, 1);
        Notification::assertNotSentTo($employee, JobApplicationSubmitted::class);
    }

    public function test_job_status_is_rechecked_when_submitting(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();
        $job->update(['status' => JobStatus::Closed]);

        $this->expectException(AuthorizationException::class);

        app(SubmitJobApplication::class)->execute($employee, $job, 'I would like to apply.');
    }

    public function test_employer_cannot_submit_an_application(): void
    {
        $job = $this->createJob();
        $employer = User::factory()->employer()->create();

        $this->expectException(AuthorizationException::class);

        app(SubmitJobApplication::class)->execute($employer, $job, 'I would like to apply.');
    }

    public function test_unverified_employee_cannot_submit_an_application(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->unverified()->create();

        $this->expectException(AuthorizationException::class);

        app(SubmitJobApplication::class)->execute($employee, $job, 'I would like to apply.');
    }

    public function test_empty_cover_letter_is_rejected(): void
    {
        $job = $this->createJob();
        $employee = User::factory()->employee()->create();

        $this->expectException(ValidationException::class);

        app(SubmitJobApplication::class)->execute($employee, $job, '');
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

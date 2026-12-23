<?php

namespace Tests\Feature\JobApplications;

use App\Enums\JobApplicationStatus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobApplicationDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_starts_submitted_and_cannot_be_duplicated(): void
    {
        $employer = User::factory()->employer()->create();
        $employee = User::factory()->employee()->create();
        $company = $employer->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'published',
        ]);

        $application = $employee->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'I have experience with PHP.',
        ]);

        $this->assertSame(JobApplicationStatus::Submitted, $application->refresh()->status);
        $this->assertTrue($application->job->is($job));

        $this->expectException(QueryException::class);

        $employee->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'A second application.',
        ]);
    }

    public function test_deleting_a_job_deletes_its_applications(): void
    {
        $employer = User::factory()->employer()->create();
        $employee = User::factory()->employee()->create();
        $company = $employer->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => 'published',
        ]);
        $application = $employee->jobApplications()->create([
            'job_id' => $job->id,
            'cover_letter' => 'I have experience with PHP.',
        ]);

        $company->delete();

        $this->assertDatabaseMissing('job_applications', ['id' => $application->id]);
    }
}

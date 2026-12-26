<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_employee_can_download_their_own_resume(): void
    {
        $candidate = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();
        $employer = User::factory()->employer()->create();

        $this->assertTrue(Gate::forUser($candidate)->allows('downloadResume', $candidate));
        $this->assertSame(404, Gate::forUser($other)->inspect('downloadResume', $candidate)->status());
        $this->assertSame(404, Gate::forUser($employer)->inspect('downloadResume', $employer)->status());
    }

    public function test_employer_needs_a_visible_application_to_their_own_company_to_download_a_resume(): void
    {
        $owner = User::factory()->employer()->create();
        $stranger = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software',
            'employment_type' => 'full_time', 'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
        $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);

        $this->assertTrue(Gate::forUser($owner)->allows('downloadResume', $candidate));
        $this->assertSame(404, Gate::forUser($stranger)->inspect('downloadResume', $candidate)->status());

        $company->forceFill(['blocked_at' => now()])->save();

        $this->assertSame(404, Gate::forUser($owner)->inspect('downloadResume', $candidate)->status());
    }
}

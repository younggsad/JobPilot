<?php

namespace Tests\Feature;

use App\Enums\EmployerApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('Apply for permission to publish jobs.')
            ->assertDontSee('Review applications for your jobs.')
            ->assertDontSee('Manage your company profiles.')
            ->assertDontSee('Review requests for employer access.');
    }

    public function test_employer_dashboard_shows_employer_actions(): void
    {
        $this->actingAs(User::factory()->employer()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Manage your company profiles.')
            ->assertSee('Create and manage your job listings.')
            ->assertSee('Review applications for your jobs.')
            ->assertSee(route('incoming-applications.index'))
            ->assertDontSee('Review requests for employer access.');
    }

    public function test_admin_dashboard_shows_review_actions(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Review requests for employer access.')
            ->assertDontSee('Review applications for your jobs.')
            ->assertDontSee('Manage your company profiles.');
    }

    public function test_employee_dashboard_counts_only_own_applications(): void
    {
        $employee = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();
        $employer = User::factory()->employer()->create();
        $job = $employer->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $employee->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello'])
            ->forceFill(['status' => JobApplicationStatus::InReview])->save();
        $other->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);

        $this->actingAs($employee)->get(route('dashboard'))
            ->assertOk()->assertSee('My applications')->assertSee('In progress')
            ->assertSeeInOrder(['My applications', '1', 'In progress', '1']);
    }

    public function test_employer_dashboard_counts_only_owned_jobs_and_incoming_applications(): void
    {
        $employer = User::factory()->employer()->create();
        $otherEmployer = User::factory()->employer()->create();
        $employee = User::factory()->employee()->create();
        $company = $employer->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $otherJob = $otherEmployer->companies()->create(['name' => 'Other'])->jobs()->create([
            'title' => 'Designer', 'description' => 'Design software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $employee->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $employee->jobApplications()->create(['job_id' => $otherJob->id, 'cover_letter' => 'Hello']);

        $this->actingAs($employer)->get(route('dashboard'))
            ->assertOk()->assertSeeInOrder(['Companies', '1', 'Published jobs', '1', 'New applications', '1']);
    }

    public function test_dashboard_metrics_follow_company_and_candidate_visibility(): void
    {
        $owner = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
        $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello'])
            ->forceFill(['status' => JobApplicationStatus::InReview])->save();
        $other = User::factory()->employee()->create();
        $other->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);

        $company->forceFill(['blocked_at' => now()])->save();
        $this->assertSame(['Companies' => 1, 'Published jobs' => 0, 'New applications' => 0], $this->metricsFor($owner));
        $this->assertSame(['My applications' => 0, 'In progress' => 0], $this->metricsFor($candidate));

        $company->forceFill(['blocked_at' => null])->save();
        $this->assertSame(['My applications' => 1, 'In progress' => 1], $this->metricsFor($candidate));
        $this->assertSame(1, $this->metricsFor($owner)['New applications']);
        $other->forceFill(['blocked_at' => now()])->save();
        $this->assertSame(['Companies' => 1, 'Published jobs' => 1, 'New applications' => 0], $this->metricsFor($owner));
    }

    private function metricsFor(User $user): array
    {
        return array_column(Livewire::actingAs($user)->test('pages::dashboard')->get('metrics'), 'value', 'label');
    }

    public function test_admin_dashboard_counts_pending_requests(): void
    {
        $user = User::factory()->employee()->create();
        foreach ([EmployerApplicationStatus::Pending, EmployerApplicationStatus::Rejected] as $status) {
            $user->employerApplications()->create(['company_name' => 'Acme', 'status' => $status]);
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertOk()->assertSeeInOrder(['Pending employer requests', '1']);
    }
}

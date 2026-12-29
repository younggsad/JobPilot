<?php

namespace Tests\Feature;

use App\Enums\EmployerApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Enums\JobStatus;
use App\Models\User;
use App\Queries\DashboardMetricsQuery;
use App\Queries\EmployerJobsQuery;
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

    public function test_dashboard_matches_job_and_application_lists_across_statuses(): void
    {
        $owner = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        foreach (JobApplicationStatus::cases() as $status) {
            $job = $company->jobs()->create([
                'title' => 'Developer', 'description' => 'Build software.',
                'employment_type' => 'full_time', 'workplace_type' => 'remote',
                'status' => $status === JobApplicationStatus::Submitted ? JobStatus::Closed : JobStatus::Published,
            ]);
            $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello'])
                ->forceFill(['status' => $status])->save();
        }
        $company->jobs()->create([
            'title' => 'Draft', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => JobStatus::Draft,
        ]);

        $jobs = app(EmployerJobsQuery::class)->paginate($owner)->getCollection();
        $incoming = Livewire::actingAs($owner)->test('pages::incoming-applications.index')->get('applications');
        $own = Livewire::actingAs($candidate)->test('pages::applications.index')->get('applications');
        $this->assertSame(5, $own->total());
        $this->assertSame(5, $incoming->total());
        $this->assertSame(6, $jobs->count());

        $this->assertSame([
            'Companies' => 1,
            'Published jobs' => $jobs->where('status', JobStatus::Published)->count(),
            'New applications' => $incoming->getCollection()->where('status', JobApplicationStatus::Submitted)->count(),
        ], $this->metricsFor($owner));
        $this->assertSame(['My applications' => $own->total(), 'In progress' => 2], $this->metricsFor($candidate));

        $owner->forceFill(['blocked_at' => now()])->save();
        $this->assertSame(0, Livewire::actingAs($candidate)->test('pages::applications.index')->get('applications')->total());
        $this->assertSame(['My applications' => 0, 'In progress' => 0], $this->metricsFor($candidate));
    }

    public function test_admin_counts_only_pending_requests_across_pages(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (User::factory()->employee()->count(11)->create() as $user) {
            $user->employerApplications()->create(['company_name' => 'Acme', 'status' => EmployerApplicationStatus::Pending]);
        }
        foreach ([EmployerApplicationStatus::Rejected, EmployerApplicationStatus::Approved, EmployerApplicationStatus::Cancelled] as $status) {
            User::factory()->employee()->create()->employerApplications()->create(['company_name' => 'Other', 'status' => $status]);
        }

        $list = Livewire::actingAs($admin)->test('pages::admin.employer-applications.index')->get('applications');
        $this->assertSame(14, $list->total());
        $this->assertSame(10, $list->count());
        $this->assertSame(['Pending employer requests' => 11], $this->metricsFor($admin));
    }

    public function test_query_uses_the_supplied_user_without_an_authenticated_session(): void
    {
        $candidate = User::factory()->employee()->create();
        $owner = User::factory()->employer()->create();
        $owner->companies()->create(['name' => 'Acme']);
        $query = app(DashboardMetricsQuery::class);

        $this->assertSame(['Companies' => 1, 'Published jobs' => 0, 'New applications' => 0],
            array_column($query->forUser($owner), 'value', 'label'));
        $this->assertSame(['My applications' => 0, 'In progress' => 0],
            array_column($query->forUser($candidate), 'value', 'label'));
    }
}

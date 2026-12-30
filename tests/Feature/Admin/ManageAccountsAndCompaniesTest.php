<?php

namespace Tests\Feature\Admin;

use App\Enums\JobStatus;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManageAccountsAndCompaniesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_block_and_unblock_user_but_not_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->employee()->create();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($employee->email);

        Livewire::actingAs($admin)->test('pages::admin.users.show', ['user' => $employee])
            ->call('setBlocked', true)
            ->call('setBlocked', true);

        $this->assertNotNull($employee->fresh()->blocked_at);
        $this->actingAs($employee)->get(route('dashboard'))->assertForbidden();

        Livewire::actingAs($admin)->test('pages::admin.users.show', ['user' => $employee])
            ->call('setBlocked', false)
            ->call('setBlocked', false);

        $this->assertNull($employee->fresh()->blocked_at);
        $this->actingAs($employee)->get(route('dashboard'))->assertOk();

        Livewire::actingAs($admin)->test('pages::admin.users.show', ['user' => $admin])
            ->call('setBlocked', true)->assertForbidden();
    }

    public function test_company_block_hides_jobs_and_delete_removes_dependents(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->employer()->create();
        $employee = User::factory()->employee()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Build applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
        $employee->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $employee->savedJobs()->attach($job);

        $secondTab = Livewire::actingAs($admin)->test('pages::admin.companies.show', ['company' => $company]);
        Livewire::actingAs($admin)->test('pages::admin.companies.show', ['company' => $company])
            ->call('setBlocked', true);
        $secondTab->call('setBlocked', true);

        $this->actingAs($owner)->get(route('companies.index'))->assertSee('Acme')->assertSee('Blocked')
            ->assertDontSee(route('companies.show', $company))->assertDontSee(route('companies.edit', $company));
        $this->get(route('companies.show', $company))->assertNotFound();
        $this->get(route('companies.edit', $company))->assertNotFound();

        $this->get(route('careers.index'))->assertDontSee('PHP Developer');
        $this->get(route('careers.show', $job))->assertNotFound();
        $this->actingAs($employee)->get(route('applications.index'))->assertDontSee('PHP Developer');

        Livewire::actingAs($admin)->test('pages::admin.companies.show', ['company' => $company])
            ->call('setBlocked', false)
            ->call('setBlocked', false);

        $this->actingAs($owner)->get(route('companies.index'))
            ->assertSee(route('companies.show', $company))->assertSee(route('companies.edit', $company));

        $this->get(route('careers.show', $job))->assertOk();

        $report = JobReport::query()->create([
            'user_id' => $employee->id, 'job_id' => $job->id, 'job_title' => $job->title, 'reason' => 'Misleading information.',
        ]);
        $this->actingAs($admin)->delete(route('admin.companies.destroy', $company))
            ->assertRedirect(route('admin.companies.index'));
        $this->assertDatabaseHas('job_reports', [
            'id' => $report->id, 'job_id' => null, 'job_title' => $job->title, 'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
        $this->assertDatabaseCount('job_applications', 0);
        $this->assertDatabaseCount('saved_jobs', 0);
    }

    public function test_non_admin_cannot_open_management_pages(): void
    {
        $employee = User::factory()->employee()->create();
        $this->actingAs($employee)->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.companies.index'))->assertForbidden();
    }

    public function test_blocked_employee_application_is_hidden_and_restored(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->employer()->create();
        $employee = User::factory()->employee()->create();
        $job = $owner->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Build applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
        $application = $employee->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);

        $this->actingAs($owner)->get(route('incoming-applications.index'))->assertSee($employee->name);

        Livewire::actingAs($admin)->test('pages::admin.users.show', ['user' => $employee])
            ->call('setBlocked', true);

        $this->actingAs($owner)->get(route('incoming-applications.index'))->assertDontSee($employee->name);
        $this->get(route('incoming-applications.show', $application))->assertNotFound();

        Livewire::actingAs($admin)->test('pages::admin.users.show', ['user' => $employee])
            ->call('setBlocked', false);

        $this->actingAs($owner)->get(route('incoming-applications.show', $application))->assertOk();
    }
}

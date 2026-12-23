<?php

namespace Tests\Feature\Careers;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class JobReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_report_published_job_only_once_even_after_rejection(): void
    {
        Notification::fake();
        $job = $this->createJob();
        $candidate = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($candidate)->test('pages::careers.show', ['job' => $job])
            ->set('report_reason', 'This listing has misleading information.')
            ->call('submitReport')
            ->assertHasNoErrors()
            ->assertSee('You reported this job');

        $report = JobReport::query()->firstOrFail();
        $this->assertSame($candidate->id, $report->user_id);
        $this->assertDatabaseCount('job_reports', 1);

        Livewire::actingAs($admin)->test('pages::admin.job-reports.show', ['report' => $report])
            ->set('review_reason', 'The listing follows our rules.')
            ->call('reject')->assertRedirect(route('admin.job-reports.index'));

        $this->assertSame('rejected', $report->fresh()->status);
        Notification::assertSentTo($candidate, JobReportReviewed::class);

        Livewire::actingAs($candidate)->test('pages::careers.show', ['job' => $job])
            ->set('report_reason', 'I want to report the same job again.')
            ->call('submitReport')->assertHasErrors(['reason']);
        $this->assertDatabaseCount('job_reports', 1);
    }

    public function test_admin_removes_only_reported_job_and_notifies_all_pending_reporters_and_owner(): void
    {
        Notification::fake();
        $job = $this->createJob();
        $otherJob = $this->createJob();
        $first = User::factory()->employee()->create();
        $second = User::factory()->employee()->create();
        $admin = User::factory()->admin()->create();
        $owner = $job->company->user;
        $reports = collect([$first, $second])->map(fn (User $user) => JobReport::query()->create([
            'user_id' => $user->id,
            'job_id' => $job->id,
            'job_title' => $job->title,
            'reason' => 'This listing contains false claims.',
        ]));
        $first->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $first->savedJobs()->attach($job);

        Livewire::actingAs($admin)->test('pages::admin.job-reports.show', ['report' => $reports[0]])
            ->set('review_reason', 'The employer supplied false information.')
            ->call('removeJob')->assertRedirect(route('admin.job-reports.index'));

        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
        $this->assertDatabaseHas('job_listings', ['id' => $otherJob->id]);
        $this->assertDatabaseCount('job_applications', 0);
        $this->assertDatabaseCount('saved_jobs', 0);
        $this->assertDatabaseCount('job_reports', 2);
        $this->assertSame('removed', $reports[0]->fresh()->status);
        $this->assertNull($reports[0]->fresh()->job_id);
        $this->assertSame('removed', $reports[1]->fresh()->status);
        Notification::assertSentTo($first, JobReportReviewed::class);
        Notification::assertSentTo($second, JobReportReviewed::class);
        Notification::assertSentTo($owner, JobRemovedByModerator::class);

        Livewire::actingAs($admin)->test('pages::admin.job-reports.show', ['report' => $reports[0]])
            ->set('review_reason', 'Repeat action')
            ->call('removeJob')->assertHasErrors(['review_reason']);
    }

    public function test_guests_and_other_roles_cannot_submit_or_review_reports(): void
    {
        $job = $this->createJob();
        $employer = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $report = JobReport::query()->create([
            'user_id' => $candidate->id,
            'job_id' => $job->id,
            'job_title' => $job->title,
            'reason' => 'This listing contains false claims.',
        ]);

        Livewire::actingAs($employer)->test('pages::careers.show', ['job' => $job])
            ->set('report_reason', 'This should be forbidden.')
            ->call('submitReport')->assertForbidden();

        $this->actingAs($candidate)->get(route('admin.job-reports.index'))->assertForbidden();
        $this->get(route('admin.job-reports.show', $report))->assertForbidden();
    }

    private function createJob(): Job
    {
        return User::factory()->employer()->create()->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Build software.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
    }
}

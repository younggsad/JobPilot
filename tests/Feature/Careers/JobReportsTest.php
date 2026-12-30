<?php

namespace Tests\Feature\Careers;

use App\Actions\JobReport\ReviewJobReport;
use App\Actions\JobReport\SubmitJobReport;
use App\Enums\JobReportStatus;
use App\Enums\JobStatus;
use App\Events\JobListingRemovedByModerator;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class JobReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_can_report_published_job_only_once_even_after_rejection(): void
    {
        Event::fake([JobListingRemovedByModerator::class]);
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

        $this->assertSame(JobReportStatus::Rejected, $report->fresh()->status);
        Event::assertNotDispatched(JobListingRemovedByModerator::class);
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
        $reports = [$this->createReport($job, $first), $this->createReport($job, $second)];
        $reports[0]->update(['job_title' => 'Original title']);
        $closed = $this->createReport($job, User::factory()->employee()->create());
        $closed->update(['status' => 'rejected']);
        $first->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $first->savedJobs()->attach($job);

        Livewire::actingAs($admin)->test('pages::admin.job-reports.show', ['report' => $reports[0]])
            ->set('review_reason', 'The employer supplied false information.')
            ->call('removeJob')->assertRedirect(route('admin.job-reports.index'));

        $this->assertDatabaseMissing('job_listings', ['id' => $job->id]);
        $this->assertDatabaseHas('job_listings', ['id' => $otherJob->id]);
        $this->assertDatabaseCount('job_applications', 0);
        $this->assertDatabaseCount('saved_jobs', 0);
        $this->assertDatabaseCount('job_reports', 3);
        $this->assertSame(JobReportStatus::Rejected, $closed->fresh()->status);
        $this->assertSame(JobReportStatus::Removed, $reports[0]->fresh()->status);
        $this->assertNull($reports[0]->fresh()->job_id);
        $this->assertSame(JobReportStatus::Removed, $reports[1]->fresh()->status);
        Notification::assertSentTo($first, JobReportReviewed::class, fn ($notice) => $notice->jobTitle === 'Original title'
            && $notice->result === 'removed' && $notice->reason === 'The employer supplied false information.');
        Notification::assertSentTo($second, JobReportReviewed::class, fn ($notice) => $notice->jobTitle === $job->title);
        Notification::assertSentTo($owner, JobRemovedByModerator::class, fn ($notice) => $notice->jobTitle === $job->title);
        Notification::assertCount(3);

        Event::fake([JobListingRemovedByModerator::class]);
        Livewire::actingAs($admin)->test('pages::admin.job-reports.show', ['report' => $reports[0]])
            ->set('review_reason', 'Repeat action')
            ->call('removeJob')->assertHasErrors(['review_reason']);
        Event::assertNotDispatched(JobListingRemovedByModerator::class);
    }

    public function test_removal_dispatches_one_snapshot_for_two_pending_reports(): void
    {
        Event::fake([JobListingRemovedByModerator::class]);
        $job = $this->createJob();
        $ownerId = $job->company->user_id;
        $first = $this->createReport($job, User::factory()->employee()->create());
        $job->update(['title' => 'Updated title']);
        $second = $this->createReport($job, User::factory()->employee()->create());

        (new ReviewJobReport)->execute(User::factory()->admin()->create(), $first, JobReportStatus::Removed, 'Spam');

        Event::assertDispatchedTimes(JobListingRemovedByModerator::class, 1);
        $event = Event::dispatched(JobListingRemovedByModerator::class)->first()[0];
        $this->assertSame($job->id, $event->jobId);
        $this->assertSame('Updated title', $event->jobTitle);
        $this->assertSame($ownerId, $event->employerId);
        $this->assertSame('Spam', $event->reason);
        $this->assertEqualsCanonicalizing([
            ['reportId' => $first->id, 'userId' => $first->user_id, 'jobTitle' => 'PHP Developer'],
            ['reportId' => $second->id, 'userId' => $second->user_id, 'jobTitle' => 'Updated title'],
        ], $event->reports);
    }

    public function test_outer_rollback_discards_removal_and_its_notifications(): void
    {
        $job = $this->createJob();
        $report = $this->createReport($job, User::factory()->employee()->create());
        $admin = User::factory()->admin()->create();

        DB::beginTransaction();
        try {
            (new ReviewJobReport)->execute($admin, $report, JobReportStatus::Removed, 'Spam');
            $this->assertModelMissing($job);
            $this->assertDatabaseCount('notifications', 2);
        } finally {
            DB::rollBack();
        }

        $this->assertModelExists($job);
        $this->assertSame(JobReportStatus::Pending, $report->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_guests_and_other_roles_cannot_submit_or_review_reports(): void
    {
        $job = $this->createJob();
        $employer = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $report = $this->createReport($job, $candidate);

        Livewire::actingAs($employer)->test('pages::careers.show', ['job' => $job])
            ->set('report_reason', 'This should be forbidden.')
            ->call('submitReport')->assertForbidden();

        $this->actingAs($candidate)->get(route('admin.job-reports.index'))->assertForbidden();
        $this->get(route('admin.job-reports.show', $report))->assertForbidden();

        Event::fake([JobListingRemovedByModerator::class]);
        Livewire::actingAs($candidate)->test('pages::admin.job-reports.show', ['report' => $report])
            ->set('review_reason', 'Spam')
            ->call('removeJob')->assertForbidden();
        Event::assertNotDispatched(JobListingRemovedByModerator::class);
    }

    public function test_a_blocked_reporter_cannot_submit_using_a_stale_account(): void
    {
        $candidate = User::factory()->employee()->create();
        $candidate->fresh()->forceFill(['blocked_at' => now()])->save();

        try {
            app(SubmitJobReport::class)->execute($candidate, $this->createJob(), 'Spam');
            $this->fail('A blocked candidate submitted a report.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertDatabaseCount('job_reports', 0);
        }
    }

    public function test_moderation_rechecks_admin_access_before_deleting_a_job(): void
    {
        Notification::fake();
        $job = $this->createJob();
        $report = $this->createReport($job, User::factory()->employee()->create());
        $admin = User::factory()->admin()->create();
        $admin->fresh()->forceFill(['email_verified_at' => null])->save();

        try {
            (new ReviewJobReport)->execute($admin, $report, JobReportStatus::Removed, 'Spam');
            $this->fail('An unverified administrator removed a job.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertModelExists($job);
            $this->assertNull($report->refresh()->reviewed_at);
            Notification::assertNothingSent();
        }
    }

    public function test_pending_is_not_a_review_decision_and_review_is_final(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $job = $this->createJob();
        $candidate = User::factory()->employee()->create();
        $report = $this->createReport($job, $candidate);
        $this->assertSame(JobReportStatus::Pending, $report->status);
        $review = new ReviewJobReport;

        $this->actingAs($admin)->get(route('admin.job-reports.index'))->assertOk()->assertSee('Pending');
        try {
            $review->execute($admin, $report, JobReportStatus::Pending, 'Invalid');
            $this->fail('Pending was accepted as a review decision.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('review_reason', $exception->errors());
            $this->assertSame(JobReportStatus::Pending, $report->refresh()->status);
            $this->assertNull($report->reviewed_at);
            Notification::assertNothingSent();
        }

        $review->execute($admin, $report, JobReportStatus::Rejected, 'Valid listing');
        try {
            $review->execute($admin, $report, JobReportStatus::Removed, 'Repeated');
            $this->fail('A reviewed report was processed again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('review_reason', $exception->errors());
            $this->assertSame(JobReportStatus::Rejected, $report->refresh()->status);
            $this->assertSame('Valid listing', $report->review_reason);
            $this->assertModelExists($job);
            Notification::assertSentToTimes($candidate, JobReportReviewed::class, 1);
            $this->get(route('admin.job-reports.show', $report))->assertOk()->assertSee('Rejected');
        }
    }

    public function test_closed_job_cannot_be_saved_reported_or_applied_to_through_a_stale_model(): void
    {
        $job = $this->createJob();
        $candidate = User::factory()->employee()->create();
        $job->fresh()->update(['status' => JobStatus::Closed]);

        $this->assertFalse($candidate->can('save', $job));
        $this->assertFalse($candidate->can('create', [JobApplication::class, $job]));
        try {
            app(SubmitJobReport::class)->execute($candidate, $job, 'Spam');
            $this->fail('A closed job was reported.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
            $this->assertDatabaseCount('job_reports', 0);
        }
    }

    public function test_guest_cannot_report_a_job(): void
    {
        Livewire::test('pages::careers.show', ['job' => $this->createJob()])
            ->set('report_reason', 'Misleading information.')
            ->call('submitReport')->assertForbidden();

        $this->assertDatabaseCount('job_reports', 0);
    }

    public function test_closed_job_cannot_be_refreshed_from_an_open_page(): void
    {
        $job = $this->createJob();
        $page = Livewire::test('pages::careers.show', ['job' => $job]);
        $job->update(['status' => JobStatus::Closed]);

        $page->call('$refresh')->assertForbidden();
    }

    private function createReport(Job $job, User $candidate): JobReport
    {
        return JobReport::query()->create([
            'user_id' => $candidate->id,
            'job_id' => $job->id,
            'job_title' => $job->title,
            'reason' => 'This listing contains false claims.',
        ]);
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

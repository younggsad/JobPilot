<?php

namespace Tests\Feature\Careers;

use App\Actions\JobReport\ReviewJobReport;
use App\Enums\JobReportStatus;
use App\Enums\JobStatus;
use App\Models\JobReport;
use App\Models\User;
use App\Notifications\JobRemovedByModerator;
use App\Notifications\JobReportReviewed;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JobRemovalTransactionTest extends TestCase
{
    public function test_second_notification_failure_rolls_back_removal_and_allows_a_clean_retry(): void
    {
        // Use a real commit and a database queue so queued delivery cannot look synchronous.
        config([
            'database.default' => 'moderation_testing',
            'database.connections.moderation_testing' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'moderation_testing',
            'queue.connections.database.queue' => 'moderation-test',
        ]);
        $this->artisan('migrate')->assertSuccessful();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->employer()->create();
        $job = $owner->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => JobStatus::Published,
        ]);
        $candidates = User::factory()->employee()->count(2)->create();
        $candidates[0]->savedJobs()->attach($job);
        $application = $candidates[0]->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $reports = $candidates->map(fn (User $user) => JobReport::query()->create([
            'user_id' => $user->id,
            'job_id' => $job->id,
            'job_title' => $job->title,
            'reason' => 'Misleading information',
        ]));

        DB::statement(<<<'SQL'
            CREATE TRIGGER reject_second_notification BEFORE INSERT ON notifications
            WHEN (SELECT COUNT(*) FROM notifications) = 1
            BEGIN SELECT RAISE(ABORT, 'second notification rejected'); END
            SQL);

        $action = new ReviewJobReport;
        try {
            $action->execute($admin, $reports[0], JobReportStatus::Removed, 'Spam');
            $this->fail('Expected the second notification insert to fail.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('second notification rejected', $exception->getMessage());
        }

        $this->assertSame(0, DB::transactionLevel());
        $this->assertModelExists($job);
        $this->assertModelExists($application);
        $this->assertDatabaseHas('saved_jobs', ['job_id' => $job->id, 'user_id' => $candidates[0]->id]);
        foreach ($reports as $report) {
            $this->assertDatabaseHas('job_reports', [
                'id' => $report->id, 'status' => 'pending', 'job_id' => $job->id,
                'review_reason' => null, 'reviewed_by' => null, 'reviewed_at' => null,
            ]);
        }
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('notifications', 0);

        DB::statement('DROP TRIGGER reject_second_notification');
        $action->execute($admin, $reports[0]->refresh(), JobReportStatus::Removed, 'Spam');

        $this->assertModelMissing($job);
        $this->assertModelMissing($application);
        $this->assertDatabaseCount('saved_jobs', 0);
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $owner->id, 'type' => JobRemovedByModerator::class]);
        foreach ($reports as $report) {
            $this->assertDatabaseHas('job_reports', ['id' => $report->id, 'status' => 'removed', 'job_id' => null]);
            $this->assertDatabaseHas('notifications', ['notifiable_id' => $report->user_id, 'type' => JobReportReviewed::class]);
        }
        $this->assertDatabaseCount('jobs', 0);
    }
}

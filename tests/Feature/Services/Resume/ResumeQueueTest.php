<?php

namespace Tests\Feature\Services\Resume;

use App\Models\User;
use App\Services\Resume\ReplaceResumeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ResumeQueueTest extends TestCase
{
    private User $candidate;

    protected function setUp(): void
    {
        parent::setUp();

        // A separate in-memory database lets the outer transaction really commit.
        config([
            'database.default' => 'resume_testing',
            'database.connections.resume_testing' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'resume_testing',
            'queue.connections.database.after_commit' => false,
        ]);
        $this->artisan('migrate')->assertSuccessful();
        Storage::fake('local')->put('resumes/old.pdf', 'old');
        $this->candidate = User::factory()->employee()->create(['resume_path' => 'resumes/old.pdf']);
    }

    public function test_database_job_is_inserted_only_after_outer_commit(): void
    {
        DB::transaction(function (): void {
            (new ReplaceResumeService)->replace($this->candidate, UploadedFile::fake()->create('new.pdf'));

            $this->assertDatabaseCount('jobs', 0);
        });

        $this->assertDatabaseCount('jobs', 1);
        Storage::disk('local')->assertExists(['resumes/old.pdf', $this->candidate->fresh()->resume_path]);
    }

    public function test_profile_save_succeeds_and_deletes_old_file_when_queue_insert_fails(): void
    {
        $this->rejectJobInserts();
        Log::spy();

        Livewire::actingAs($this->candidate)->test('pages::candidate-profile')
            ->set('city', 'Berlin')
            ->set('resumeUpload', UploadedFile::fake()->create('new.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('resumeUpload', null)
            ->assertSee('View PDF');

        $current = $this->candidate->fresh();
        $this->assertSame('Berlin', $current->city);
        $this->assertDatabaseCount('jobs', 0);
        Storage::disk('local')->assertMissing('resumes/old.pdf')->assertExists($current->resume_path);
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context) => $context['exception_class'] === QueryException::class
            && $context['path_sha256'] === hash('sha256', 'resumes/old.pdf'));
        Log::shouldNotHaveReceived('error');
    }

    public function test_double_failure_keeps_the_committed_resume_and_logs_the_file_for_manual_review(): void
    {
        $this->rejectJobInserts();
        Log::spy();
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('delete')->once()->with('resumes/old.pdf')->andReturn(false);
        Storage::set('local', $failingDisk);

        DB::transaction(function (): void {
            (new ReplaceResumeService)->replace($this->candidate, UploadedFile::fake()->createWithContent('new.pdf', 'new'));
            Log::shouldNotHaveReceived('warning');
        });

        $current = $this->candidate->fresh();
        $this->assertSame('new', $disk->get($current->resume_path));
        $disk->assertExists('resumes/old.pdf');
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        Log::shouldHaveReceived('warning')->once();
        Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context) => $context['exception_class'] === RuntimeException::class
            && $context['path_sha256'] === hash('sha256', 'resumes/old.pdf'));
    }

    public function test_broken_warning_log_does_not_prevent_synchronous_cleanup(): void
    {
        $this->rejectJobInserts();
        Log::shouldReceive('warning')->once()->andThrow(new RuntimeException('Log unavailable'));

        (new ReplaceResumeService)->replace($this->candidate, UploadedFile::fake()->createWithContent('new.pdf', 'new'));

        $disk = Storage::disk('local');
        $disk->assertMissing('resumes/old.pdf');
        $this->assertSame('new', $disk->get($this->candidate->fresh()->resume_path));
    }

    public function test_broken_error_log_does_not_interrupt_save_after_failed_fallback(): void
    {
        $this->rejectJobInserts();
        Log::shouldReceive('warning')->once();
        Log::shouldReceive('error')->once()->andThrow(new RuntimeException('Log unavailable'));
        $disk = Storage::disk('local');
        $failingDisk = Mockery::mock($disk)->makePartial();
        $failingDisk->shouldReceive('delete')->once()->with('resumes/old.pdf')->andReturn(false);
        Storage::set('local', $failingDisk);

        (new ReplaceResumeService)->replace($this->candidate, UploadedFile::fake()->createWithContent('new.pdf', 'new'));

        $disk->assertExists('resumes/old.pdf');
        $this->assertSame('new', $disk->get($this->candidate->fresh()->resume_path));
    }

    private function rejectJobInserts(): void
    {
        DB::statement("CREATE TRIGGER reject_job BEFORE INSERT ON jobs BEGIN SELECT RAISE(ABORT, 'queue unavailable'); END");
    }

    public function test_outer_rollback_discards_the_job_and_the_new_file(): void
    {
        DB::beginTransaction();
        try {
            (new ReplaceResumeService)->replace($this->candidate, UploadedFile::fake()->create('new.pdf'));
            $this->assertDatabaseCount('jobs', 0);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('jobs', 0);
        $this->assertSame('resumes/old.pdf', $this->candidate->fresh()->resume_path);
        $this->assertSame(['resumes/old.pdf'], Storage::disk('local')->files('resumes'));
    }
}

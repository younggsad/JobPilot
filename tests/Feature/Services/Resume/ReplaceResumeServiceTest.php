<?php

namespace Tests\Feature\Services\Resume;

use App\Jobs\DeleteReplacedResumeJob;
use App\Models\User;
use App\Services\Resume\ReplaceResumeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ReplaceResumeServiceTest extends TestCase
{
    use RefreshDatabase;

    private ReplaceResumeService $service;

    private User $candidate;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local')->put('resumes/old.pdf', 'old');
        $this->candidate = User::factory()->employee()->create(['resume_path' => 'resumes/old.pdf']);
        $this->service = new ReplaceResumeService;
    }

    public function test_only_replacement_queues_the_previous_path(): void
    {
        Queue::fake();
        $candidate = User::factory()->employee()->create(['resume_path' => null]);
        $this->service->replace($candidate, UploadedFile::fake()->create('one.pdf'));
        Queue::assertNothingPushed();
        $first = $candidate->fresh()->resume_path;

        $this->service->replace($candidate, UploadedFile::fake()->create('two.pdf'));
        $second = $candidate->fresh()->resume_path;
        Storage::disk('local')->assertExists([$first, $second]);
        Queue::assertPushed(DeleteReplacedResumeJob::class, fn ($job) => $job->oldPath === $first);

        $this->service->delete($candidate);
        Storage::disk('local')->assertMissing($second);
        Queue::assertCount(1);
    }

    public function test_replacements_read_the_latest_path_even_with_a_stale_user(): void
    {
        $this->service->replace($this->candidate, UploadedFile::fake()->create('one.pdf'));
        $first = $this->candidate->fresh()->resume_path;
        $this->service->replace($this->candidate, UploadedFile::fake()->createWithContent('two.pdf', 'second'), ['city' => 'Berlin']);

        $current = $this->candidate->fresh();
        $this->assertSame('Berlin', $current->city);
        $this->assertNotSame($first, $current->resume_path);
        $this->assertSame([$current->resume_path], Storage::disk('local')->files('resumes'));
        $this->assertSame('second', Storage::disk('local')->get($current->resume_path));
    }

    public function test_delete_removes_the_latest_file_and_can_be_repeated(): void
    {
        $this->service->replace($this->candidate, UploadedFile::fake()->create('new.pdf'));
        $this->service->delete($this->candidate);
        $this->service->delete($this->candidate);

        $this->assertNull($this->candidate->fresh()->resume_path);
        $this->assertSame([], Storage::disk('local')->files('resumes'));
    }

    public function test_failed_explicit_deletion_is_retried_after_commit(): void
    {
        Queue::fake();
        $disk = Storage::disk('local');
        Storage::shouldReceive('disk')->once()->with('local')->andReturnSelf();
        Storage::shouldReceive('delete')->once()->with('resumes/old.pdf')->andReturn(false);

        $this->service->delete($this->candidate);

        $this->assertNull($this->candidate->fresh()->resume_path);
        Queue::assertPushed(DeleteReplacedResumeJob::class, fn ($job) => $job->oldPath === 'resumes/old.pdf');
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);
        (new DeleteReplacedResumeJob('resumes/old.pdf'))->handle();
        $disk->assertMissing('resumes/old.pdf');
    }

    public function test_outer_rollback_preserves_the_original_profile_and_file(): void
    {
        DB::beginTransaction();
        try {
            $this->service->replace($this->candidate, UploadedFile::fake()->create('new.pdf'), ['name' => 'Changed']);
            Storage::disk('local')->assertExists(['resumes/old.pdf', $this->candidate->fresh()->resume_path]);
        } finally {
            DB::rollBack();
        }

        $this->assertSame($this->candidate->name, $this->candidate->fresh()->name);
        $this->assertSame('resumes/old.pdf', $this->candidate->fresh()->resume_path);
        $this->assertSame(['resumes/old.pdf'], Storage::disk('local')->files('resumes'));
    }

    public function test_failed_write_leaves_the_profile_unchanged(): void
    {
        $disk = Storage::disk('local');
        Storage::shouldReceive('disk')->with('local')->andReturnSelf();
        Storage::shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('delete')->once()->andReturn(true);

        try {
            $this->service->replace($this->candidate, UploadedFile::fake()->create('new.pdf'), ['name' => 'Changed']);
            $this->fail('Expected upload validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('resumeUpload', $exception->errors());
        }

        $this->assertSame($this->candidate->name, $this->candidate->fresh()->name);
        $this->assertSame('resumes/old.pdf', $this->candidate->fresh()->resume_path);
        $disk->assertExists('resumes/old.pdf');
    }

    public function test_blocked_candidate_cannot_replace_a_file_using_a_stale_model(): void
    {
        $this->candidate->fresh()->forceFill(['blocked_at' => now()])->save();

        try {
            $this->service->replace($this->candidate, UploadedFile::fake()->create('new.pdf'));
            $this->fail('Expected access to be denied.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame(['resumes/old.pdf'], Storage::disk('local')->files('resumes'));
    }

    public function test_delete_preserves_a_file_referenced_by_another_user(): void
    {
        User::factory()->employee()->create(['resume_path' => 'resumes/old.pdf']);

        $this->service->delete($this->candidate);

        $this->assertNull($this->candidate->fresh()->resume_path);
        Storage::disk('local')->assertExists('resumes/old.pdf');
    }
}

<?php

namespace Tests\Feature\Jobs;

use App\Jobs\DeleteReplacedResumeJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class DeleteReplacedResumeJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_repeated_execution_removes_only_the_replaced_file(): void
    {
        $disk = Storage::fake('local');
        $disk->put('resumes/old.pdf', 'old');
        $disk->put('resumes/current.pdf', 'current');
        User::factory()->employee()->create(['resume_path' => 'resumes/current.pdf']);
        $job = new DeleteReplacedResumeJob('resumes/old.pdf');

        $job->handle();
        $disk->assertMissing('resumes/old.pdf');
        $job->handle();

        $disk->assertExists('resumes/current.pdf');
    }

    public function test_a_file_in_use_when_the_job_runs_is_preserved(): void
    {
        $disk = Storage::fake('local');
        $disk->put('resumes/shared.pdf', 'shared');
        $job = new DeleteReplacedResumeJob('resumes/shared.pdf');
        User::factory()->employee()->create(['resume_path' => 'resumes/shared.pdf']);

        $job->handle();

        $disk->assertExists('resumes/shared.pdf');
    }

    public function test_invalid_paths_are_reported_without_accessing_storage(): void
    {
        Exceptions::fake();
        Storage::shouldReceive('disk')->never();

        foreach (['other.pdf', 'resumes/../other.pdf', 'resumes/sub/file.pdf', 'resumes/file.txt', 'resumes/..\other.pdf'] as $path) {
            (new DeleteReplacedResumeJob($path))->handle();
        }

        Exceptions::assertReported(InvalidArgumentException::class);
    }

    public function test_failed_deletion_of_an_existing_file_throws_for_retry(): void
    {
        Storage::shouldReceive('disk')->with('local')->andReturnSelf();
        Storage::shouldReceive('delete')->once()->with('resumes/old.pdf')->andReturn(false);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Could not delete an unused resume.');

        (new DeleteReplacedResumeJob('resumes/old.pdf'))->handle();
    }
}

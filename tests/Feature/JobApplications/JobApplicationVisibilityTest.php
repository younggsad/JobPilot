<?php

namespace Tests\Feature\JobApplications;

use App\Actions\JobApplication\SubmitJobApplication;
use App\Actions\JobApplication\UpdateJobApplicationStatus;
use App\Enums\JobApplicationStatus;
use App\Enums\UserRole;
use App\Models\Job;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class JobApplicationVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private User $candidate;

    private User $owner;

    private Job $job;

    protected function setUp(): void
    {
        parent::setUp();

        $this->candidate = User::factory()->employee()->create();
        $this->owner = User::factory()->employer()->create();
        $this->job = $this->owner->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software.',
            'employment_type' => 'full_time', 'workplace_type' => 'remote', 'status' => 'published',
        ]);
    }

    public function test_both_lists_page_by_creation_time_then_id_without_gaps(): void
    {
        $this->freezeTime();
        $ids = [];
        for ($i = 0; $i < 12; $i++) {
            $job = $this->job->replicate();
            $job->save();
            $application = $this->candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
            $ids[] = $application->id;
        }
        $this->travel(1)->minute();
        $newest = $this->candidate->jobApplications()->create(['job_id' => $this->job->id, 'cover_letter' => 'Latest']);
        $expected = [$newest->id, ...array_reverse($ids)];

        foreach (['applications' => $this->candidate, 'incoming-applications' => $this->owner] as $page => $user) {
            $list = Livewire::actingAs($user)->test("pages::$page.index");
            $this->assertSame(array_slice($expected, 0, 10), $list->get('applications')->getCollection()->modelKeys());
            $list->call('nextPage');
            $this->assertSame(array_slice($expected, 10), $list->get('applications')->getCollection()->modelKeys());
        }
    }

    public function test_open_details_and_lists_stop_showing_a_blocked_company(): void
    {
        $application = $this->candidate->jobApplications()->create(['job_id' => $this->job->id, 'cover_letter' => 'Private letter']);
        foreach (['applications' => $this->candidate, 'incoming-applications' => $this->owner] as $page => $user) {
            $detail = Livewire::actingAs($user)->test("pages::$page.show", ['application' => $application])
                ->assertSee('Private letter');
            $this->job->company->forceFill(['blocked_at' => now()])->save();
            $detail->call('$refresh')->assertNotFound();
            $this->get(route("$page.show", $application))->assertNotFound();
            $this->get(route("$page.index"))->assertOk()->assertDontSee($this->job->title);
            $this->job->company->forceFill(['blocked_at' => null])->save();
        }
    }

    public function test_a_stale_blocked_candidate_cannot_submit(): void
    {
        Notification::fake();
        $this->candidate->fresh()->forceFill(['blocked_at' => now()])->save();

        try {
            app(SubmitJobApplication::class)->execute($this->candidate, $this->job, 'Hello');
            $this->fail('A blocked candidate submitted an application.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('job_applications', 0);
            Notification::assertNothingSent();
        }
    }

    public function test_status_update_rechecks_employer_role_and_visibility(): void
    {
        Notification::fake();
        $application = $this->candidate->jobApplications()->create(['job_id' => $this->job->id, 'cover_letter' => 'Hello']);
        foreach ([$this->candidate, $this->job->company, $this->owner] as $target) {
            $target->fresh()->forceFill($target === $this->owner ? ['role' => UserRole::Employee] : ['blocked_at' => now()])->save();
            try {
                app(UpdateJobApplicationStatus::class)->execute($this->owner, $application, JobApplicationStatus::InReview);
                $this->fail('Status changed after access was revoked.');
            } catch (AuthorizationException) {
                $this->assertSame(JobApplicationStatus::Submitted, $application->refresh()->status);
                Notification::assertNothingSent();
            }
            $target->fresh()->forceFill(['blocked_at' => null])->save();
        }
    }
}

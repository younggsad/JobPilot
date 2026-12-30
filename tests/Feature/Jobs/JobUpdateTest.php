<?php

namespace Tests\Feature\Jobs;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_prefilled_edit_form_with_only_available_companies(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $owner->companies()->create(['name' => 'Target']);
        $owner->companies()->create(['name' => 'Blocked Company'])->forceFill(['blocked_at' => now()])->save();
        User::factory()->employer()->create()->companies()->create(['name' => 'Foreign Company']);

        $this->actingAs($owner)->get(route('jobs.edit', $job))
            ->assertOk()
            ->assertSee(route('jobs.update', $job))
            ->assertSee('name="original_company_id"', false)
            ->assertSee('PHP Developer')
            ->assertSee('Develop applications.')
            ->assertSee('Original')
            ->assertSee('Target')
            ->assertDontSee('Blocked Company')
            ->assertDontSee('Foreign Company')
            ->assertDontSee('The company cannot be changed after publication.');
    }

    public function test_owner_can_move_draft_and_update_all_fields_but_status_is_ignored(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $target = $owner->companies()->create(['name' => 'Target']);

        $this->actingAs($owner)->put(route('jobs.update', $job), [
            ...$this->form($job),
            'company_id' => $target->id,
            'status' => 'published',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $target->id,
            'title' => 'Senior PHP Developer',
            'description' => 'Develop scalable Laravel applications.',
            'location' => 'Warsaw',
            'employment_type' => 'contract',
            'workplace_type' => 'hybrid',
            'salary_min' => '5000.00',
            'salary_max' => '7000.00',
            'currency' => 'EUR',
            'status' => 'draft',
        ]);
    }

    public static function fixedCompanyStatuses(): array
    {
        return ['published' => [JobStatus::Published], 'closed' => [JobStatus::Closed]];
    }

    #[DataProvider('fixedCompanyStatuses')]
    public function test_only_other_fields_can_change_after_publication(JobStatus $status): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner, $status);
        $target = $owner->companies()->create(['name' => 'Target']);
        $form = $this->form($job);
        unset($form['company_id']);

        $this->actingAs($owner)->get(route('jobs.edit', $job))
            ->assertOk()
            ->assertSee('The company cannot be changed after publication.');

        $this->patch(route('jobs.update', $job), $form)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->from(route('jobs.edit', $job))->put(route('jobs.update', $job), [
            ...$form,
            'title' => 'Rejected change',
            'company_id' => $target->id,
        ])->assertRedirect(route('jobs.edit', $job))
            ->assertSessionHasErrors('company_id');

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id, 'company_id' => $job->company_id,
            'title' => 'Senior PHP Developer', 'status' => $status->value,
        ]);
    }

    public function test_stale_form_cannot_reverse_a_company_change(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $target = $owner->companies()->create(['name' => 'Target']);
        $this->actingAs($owner)->get(route('jobs.edit', $job))->assertOk();
        $form = $this->form($job);

        $job->company()->associate($target);
        $job->save();

        $this->put(route('jobs.update', $job), $form)
            ->assertRedirect(route('jobs.edit', $job))
            ->assertSessionHasErrors('company_id');

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id, 'company_id' => $target->id, 'title' => 'PHP Developer',
        ]);
        $this->assertSelectedCompany($job, $target->id);
    }

    public function test_publishing_while_editing_prevents_company_change(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $target = $owner->companies()->create(['name' => 'Target']);
        $this->actingAs($owner)->get(route('jobs.edit', $job))->assertOk();

        $job->update(['status' => JobStatus::Published]);

        $this->put(route('jobs.update', $job), [
            ...$this->form($job),
            'company_id' => $target->id,
        ])->assertRedirect(route('jobs.edit', $job))
            ->assertSessionHasErrors('company_id');

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id, 'company_id' => $job->company_id, 'status' => 'published', 'title' => 'PHP Developer',
        ]);
        $this->assertSelectedCompany($job, $job->company_id);
    }

    public function test_draft_cannot_move_to_blocked_company(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $target = $owner->companies()->create(['name' => 'Target']);
        $target->forceFill(['blocked_at' => now()])->save();

        $this->actingAs($owner)->put(route('jobs.update', $job), [
            ...$this->form($job),
            'company_id' => $target->id,
        ])->assertNotFound();

        $this->assertUnchanged($job);
    }

    public function test_user_cannot_move_job_to_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $target = User::factory()->employer()->create()->companies()->create(['name' => 'Target']);

        $this->actingAs($owner)->put(route('jobs.update', $job), [
            ...$this->form($job),
            'company_id' => $target->id,
        ])->assertSessionHasErrors('company_id');

        $this->assertUnchanged($job);
    }

    public static function invalidForms(): array
    {
        return [
            'missing original company' => ['original_company_id', null],
            'invalid original company' => ['original_company_id', 'abc'],
            'missing draft company' => ['company_id', null],
            'reversed salary' => ['salary_max', '4000'],
            'invalid workplace' => ['workplace_type', 'unknown'],
        ];
    }

    #[DataProvider('invalidForms')]
    public function test_invalid_form_preserves_old_input_and_does_not_update_job(string $field, ?string $value): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $form = $this->form($job);
        if ($value === null) {
            unset($form[$field]);
        } else {
            $form[$field] = $value;
        }

        $this->actingAs($owner)->from(route('jobs.edit', $job))->put(route('jobs.update', $job), $form)
            ->assertRedirect(route('jobs.edit', $job))
            ->assertSessionHasErrors($field)
            ->assertSessionHasInput('title', 'Senior PHP Developer');

        $this->get(route('jobs.edit', $job))->assertOk()->assertSee('Senior PHP Developer');
        $this->assertUnchanged($job);
    }

    public function test_owner_can_edit_other_fields_without_reentering_whole_salary(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $job->update(['salary_min' => 5000, 'salary_max' => 7000, 'currency' => 'EUR']);

        $this->actingAs($owner)->get(route('jobs.edit', $job))
            ->assertOk()
            ->assertSee('value="5000"', false)
            ->assertSee('value="7000"', false);

        $this->put(route('jobs.update', $job), $this->form($job))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'title' => 'Senior PHP Developer',
            'salary_min' => '5000.00',
            'salary_max' => '7000.00',
        ]);
    }

    public function test_owner_can_clear_salary_range_when_editing_job(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $job->update(['salary_min' => 1000, 'salary_max' => 2000, 'currency' => 'EUR']);

        $this->actingAs($owner)->put(route('jobs.update', $job), [
            ...$this->form($job),
            'salary_not_specified' => '1',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'salary_min' => null,
            'salary_max' => null,
            'currency' => null,
        ]);

        $this->get(route('jobs.edit', $job))->assertOk()->assertSee('hiddenSalary: true', false);
    }

    public function test_guest_cannot_view_or_submit_edit_form(): void
    {
        $job = $this->createJob(User::factory()->employer()->create());

        $this->get(route('jobs.edit', $job))->assertRedirect(route('login'));
        $this->put(route('jobs.update', $job), $this->form($job))->assertRedirect(route('login'));

        $this->assertUnchanged($job);
    }

    public function test_user_cannot_edit_another_users_job(): void
    {
        $job = $this->createJob(User::factory()->employer()->create());
        $actor = User::factory()->employer()->create();
        $target = $actor->companies()->create(['name' => 'Target']);

        $this->actingAs($actor)->get(route('jobs.edit', $job))->assertForbidden();
        $this->put(route('jobs.update', $job), [
            ...$this->form($job),
            'company_id' => $target->id,
        ])->assertForbidden();

        $this->assertUnchanged($job);
    }

    public function test_owner_cannot_edit_job_of_a_blocked_company(): void
    {
        $owner = User::factory()->employer()->create();
        $job = $this->createJob($owner);
        $job->company()->update(['blocked_at' => now()]);

        $this->actingAs($owner)->get(route('jobs.edit', $job))->assertForbidden();
        $this->patch(route('jobs.update', $job), $this->form($job))->assertForbidden();

        $this->assertUnchanged($job);
    }

    private function createJob(User $owner, JobStatus $status = JobStatus::Draft): Job
    {
        return $owner->companies()->create(['name' => 'Original'])->jobs()->create([
            'title' => 'PHP Developer',
            'description' => 'Develop applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'status' => $status,
        ]);
    }

    private function form(Job $job): array
    {
        return [
            'original_company_id' => $job->company_id,
            'company_id' => $job->company_id,
            'title' => 'Senior PHP Developer',
            'description' => 'Develop scalable Laravel applications.',
            'location' => 'Warsaw',
            'employment_type' => 'contract',
            'workplace_type' => 'hybrid',
            'salary_min' => '5000',
            'salary_max' => '7000',
            'currency' => ' eur ',
        ];
    }

    private function assertSelectedCompany(Job $job, int $companyId): void
    {
        $html = $this->get(route('jobs.edit', $job))->assertOk()->getContent();

        $this->assertIsString($html);
        $this->assertMatchesRegularExpression(
            '/<option\b(?=[^>]*\bvalue="'.$companyId.'")(?=[^>]*\bselected\b)[^>]*>/',
            $html,
        );
    }

    private function assertUnchanged(Job $job): void
    {
        $this->assertDatabaseHas('job_listings', [
            'id' => $job->id,
            'company_id' => $job->company_id,
            'title' => 'PHP Developer',
            'status' => 'draft',
            'salary_min' => null,
            'salary_max' => null,
        ]);
    }
}

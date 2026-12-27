<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_create_job_page(): void
    {
        $user = User::factory()->employer()->create();

        $user->companies()->create(['name' => 'Zephyr']);
        $user->companies()->create(['name' => 'Acme Corporation']);
        $user->companies()->create(['name' => 'Blocked Company'])->forceFill(['blocked_at' => now()])->save();
        User::factory()->employer()->create()->companies()->create(['name' => 'Other Company']);

        $this->actingAs($user)
            ->get(route('jobs.create'))
            ->assertOk()
            ->assertViewIs('jobs.create')
            ->assertSee(route('jobs.store'))
            ->assertSeeInOrder(['Acme Corporation', 'Zephyr'])
            ->assertDontSee('Blocked Company')
            ->assertDontSee('Other Company');
    }

    public function test_guest_cannot_view_create_job_page(): void
    {
        $this->get(route('jobs.create'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_companies_cannot_view_create_job_page(): void
    {
        $user = User::factory()->employer()->create();

        $this->actingAs($user)
            ->get(route('jobs.create'))
            ->assertForbidden();
    }

    #[DataProvider('validSalaryRanges')]
    public function test_owner_can_create_a_job(string $minimum, string $maximum, string $expectedMinimum, string $expectedMaximum): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->actingAs($user)->post(route('jobs.store'), [
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'description' => 'Develop backend applications.',
            'location' => 'Warsaw',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'salary_min' => $minimum,
            'salary_max' => $maximum,
            'currency' => ' eur ',
            'status' => 'published',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.index'));

        $this->assertDatabaseHas('job_listings', [
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'description' => 'Develop backend applications.',
            'location' => 'Warsaw',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'salary_min' => $expectedMinimum,
            'salary_max' => $expectedMaximum,
            'currency' => 'EUR',
            'status' => 'draft',
        ]);
    }

    public static function validSalaryRanges(): array
    {
        return [
            'positive range' => ['5000', '7000', '5000.00', '7000.00'],
            'zero amounts' => ['0', '0', '0.00', '0.00'],
        ];
    }

    public function test_owner_can_create_a_job_without_salary(): void
    {
        $user = User::factory()->employer()->create();
        $company = $user->companies()->create(['name' => 'Acme Corporation']);

        $this->actingAs($user)->post(route('jobs.store'), [
            ...$this->jobWithoutSalary($company->id),
            'salary_min' => '3000',
            'salary_max' => '5000',
            'currency' => '',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.index'));

        $this->assertDatabaseHas('job_listings', [
            'company_id' => $company->id,
            'salary_min' => null,
            'salary_max' => null,
            'currency' => null,
            'location' => null,
            'status' => 'draft',
        ]);
    }

    #[DataProvider('invalidSalaryRanges')]
    public function test_owner_cannot_create_job_with_invalid_salary(string $minimum, string $maximum, string $currency, string $field): void
    {
        $user = User::factory()->employer()->create();
        $company = $user->companies()->create(['name' => 'Acme Corporation']);

        $this->actingAs($user)->from(route('jobs.create'))->post(route('jobs.store'), [
            ...$this->jobWithoutSalary($company->id),
            'salary_not_specified' => '0',
            'salary_min' => $minimum,
            'salary_max' => $maximum,
            'currency' => $currency,
        ])->assertRedirect(route('jobs.create'))
            ->assertSessionHasErrors([$field])
            ->assertSessionHasInput('title', 'PHP Developer');

        $this->assertDatabaseCount('job_listings', 0);
    }

    public static function invalidSalaryRanges(): array
    {
        return [
            'missing both amounts without opting out' => ['', '', 'EUR', 'salary_min'],
            'missing minimum' => ['', '1000', 'EUR', 'salary_min'],
            'missing maximum' => ['1000', '', 'EUR', 'salary_max'],
            'negative amount' => ['-1', '1000', 'EUR', 'salary_min'],
            'not numeric' => ['abc', '1000', 'EUR', 'salary_min'],
            'reversed range' => ['2000', '1000', 'EUR', 'salary_max'],
            'fractional minimum' => ['1000.25', '2000', 'EUR', 'salary_min'],
            'fractional maximum' => ['1000', '2000.50', 'EUR', 'salary_max'],
            'outside database precision' => ['1000', '100000000', 'EUR', 'salary_max'],
            'missing currency' => ['0', '1000', '', 'currency'],
            'invalid currency' => ['1000', '2000', 'EU1', 'currency'],
        ];
    }

    public function test_user_cannot_create_job_for_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        $anotherCompany = $anotherUser->companies()->create([
            'name' => 'Another Company',
        ]);

        $this->actingAs($owner)->post(route('jobs.store'), $this->jobWithoutSalary($anotherCompany->id))
            ->assertSessionHasErrors('company_id');

        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_owner_cannot_create_a_job_for_a_blocked_company_even_with_another_available_company(): void
    {
        $owner = User::factory()->employer()->create();
        $owner->companies()->create(['name' => 'Available Company']);
        $company = $owner->companies()->create(['name' => 'Selected Company']);

        $this->actingAs($owner)->get(route('jobs.create'))->assertOk();

        $company->forceFill(['blocked_at' => now()])->save();

        $this->post(route('jobs.store'), $this->jobWithoutSalary($company->id))->assertNotFound();

        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_owner_loses_permission_to_create_a_job_when_the_only_company_is_blocked_after_opening_the_form(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Only Company']);

        $this->actingAs($owner)->get(route('jobs.create'))->assertOk();

        $company->forceFill(['blocked_at' => now()])->save();

        $this->post(route('jobs.store'), $this->jobWithoutSalary($company->id))->assertForbidden();

        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_guest_and_employee_cannot_store_a_job(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $data = $this->jobWithoutSalary($company->id);

        $this->post(route('jobs.store'), $data)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->employee()->create())
            ->post(route('jobs.store'), $data)->assertForbidden();

        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_validation_redirect_restores_the_form_and_salary_opt_out(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);

        $this->actingAs($owner)->from(route('jobs.create'))->post(route('jobs.store'), [
            ...$this->jobWithoutSalary($company->id),
            'description' => '',
        ])->assertRedirect(route('jobs.create'))
            ->assertSessionHasErrors(['description' => __('validation.required', ['attribute' => 'description'])])
            ->assertSessionHasInput('salary_not_specified', true);

        $this->get(route('jobs.create'))
            ->assertOk()
            ->assertSee('value="PHP Developer"', false);
        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_invalid_salary_checkbox_is_rejected(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);

        $this->actingAs($owner)->post(route('jobs.store'), [
            ...$this->jobWithoutSalary($company->id),
            'salary_not_specified' => 'invalid',
        ])->assertSessionHasErrors('salary_not_specified');

        $this->assertDatabaseCount('job_listings', 0);
    }

    private function jobWithoutSalary(int $companyId): array
    {
        return [
            'company_id' => $companyId,
            'title' => 'PHP Developer',
            'description' => 'Develop backend applications.',
            'employment_type' => 'full_time',
            'workplace_type' => 'remote',
            'salary_not_specified' => '1',
        ];
    }
}

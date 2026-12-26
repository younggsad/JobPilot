<?php

namespace Tests\Feature\Jobs;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_create_job_page(): void
    {
        $user = User::factory()->employer()->create();

        $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->actingAs($user)
            ->get(route('jobs.create'))
            ->assertOk();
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

        Livewire::actingAs($user)
            ->test('pages::jobs.create')
            ->set('company_id', $company->id)
            ->set('title', 'Senior PHP Developer')
            ->set('description', 'Develop backend applications.')
            ->set('location', 'Warsaw')
            ->set('employment_type', 'full_time')
            ->set('workplace_type', 'hybrid')
            ->set('salary_min', $minimum)
            ->set('salary_max', $maximum)
            ->set('currency', ' eur ')
            ->call('save')
            ->assertHasNoErrors()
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

        Livewire::actingAs($user)
            ->test('pages::jobs.create')
            ->set('salary_min', '3000')
            ->set('salary_max', '5000')
            ->set($this->jobWithoutSalary($company->id))
            ->call('save')
            ->assertHasNoErrors()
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

        Livewire::actingAs($user)
            ->test('pages::jobs.create')
            ->set('company_id', $company->id)
            ->set('title', 'PHP Developer')
            ->set('description', 'Develop backend applications.')
            ->set('employment_type', 'full_time')
            ->set('workplace_type', 'remote')
            ->set('salary_min', $minimum)
            ->set('salary_max', $maximum)
            ->set('currency', $currency)
            ->call('save')
            ->assertHasErrors([$field]);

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

        Livewire::actingAs($owner)
            ->test('pages::jobs.create')
            ->set($this->jobWithoutSalary($anotherCompany->id))
            ->call('save')
            ->assertHasErrors(['company_id' => 'exists']);

        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_owner_cannot_create_a_job_for_a_blocked_company_even_with_another_available_company(): void
    {
        $owner = User::factory()->employer()->create();
        $owner->companies()->create(['name' => 'Available Company']);
        $company = $owner->companies()->create(['name' => 'Selected Company']);

        $form = Livewire::actingAs($owner)
            ->test('pages::jobs.create')
            ->set($this->jobWithoutSalary($company->id));

        $company->forceFill(['blocked_at' => now()])->save();

        $form->call('save')->assertNotFound();

        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_owner_loses_permission_to_create_a_job_when_the_only_company_is_blocked_after_mount(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Only Company']);

        $form = Livewire::actingAs($owner)
            ->test('pages::jobs.create')
            ->set($this->jobWithoutSalary($company->id));

        $company->forceFill(['blocked_at' => now()])->save();

        $form->call('save')->assertForbidden();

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
            'salary_not_specified' => true,
        ];
    }
}

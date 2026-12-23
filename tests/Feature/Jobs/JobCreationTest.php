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

    public function test_owner_can_create_a_job(): void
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
            ->set('salary_min', '5000')
            ->set('salary_max', '7000')
            ->set('currency', 'EUR')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('jobs.index'));

        $this->assertDatabaseHas('job_listings', [
            'company_id' => $company->id,
            'title' => 'Senior PHP Developer',
            'employment_type' => 'full_time',
            'workplace_type' => 'hybrid',
            'salary_min' => '5000.00',
            'salary_max' => '7000.00',
            'currency' => 'EUR',
            'status' => 'draft',
        ]);
    }

    public function test_owner_can_create_a_job_without_salary(): void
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
            ->set('salary_not_specified', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('jobs.index'));

        $this->assertDatabaseHas('job_listings', [
            'company_id' => $company->id,
            'salary_min' => null,
            'salary_max' => null,
            'currency' => null,
            'location' => null,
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
            ->set('company_id', $anotherCompany->id)
            ->set('title', 'PHP Developer')
            ->set('description', 'Develop backend applications.')
            ->set('employment_type', 'full_time')
            ->set('workplace_type', 'remote')
            ->call('save')
            ->assertHasErrors([
                'company_id',
            ]);

        $this->assertDatabaseCount('job_listings', 0);
    }
}

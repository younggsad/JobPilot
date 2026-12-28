<?php

namespace Tests\Feature\Auth;

use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'employee',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'role' => UserRole::Employee->value,
        ]);
    }

    public function test_users_can_register_as_employers(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Employer',
            'email' => 'employer@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'employer',
            'company_name' => 'Acme Technologies',
            'company_website' => 'https://example.com',
            'description' => 'Software development company.',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', [
            'email' => 'employer@example.com',
            'role' => UserRole::Employee->value,
        ]);

        $this->assertDatabaseHas('employer_applications', [
            'company_name' => 'Acme Technologies',
            'company_website' => 'https://example.com',
            'description' => 'Software development company.',
            'status' => EmployerApplicationStatus::Pending->value,
        ]);
    }

    public function test_registration_without_a_role_returns_a_validation_error(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'missing-role@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('role')->assertSessionDoesntHaveErrors('company_name');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('employer_applications', 0);
    }

    public function test_employer_registration_requires_a_company_name(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Employer',
            'email' => 'employer@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => UserRole::Employer->value,
        ])->assertSessionHasErrors('company_name');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('employer_applications', 0);
    }

    public function test_users_cannot_register_with_an_invalid_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Invalid User',
            'email' => 'invalid@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', [
            'email' => 'invalid@example.com',
        ]);
    }
}

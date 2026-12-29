<?php

namespace Tests\Feature\EmployerApplications;

use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class EmployerApplicationIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_employer_applications_page(): void
    {
        $user = User::factory()->employee()->create();

        $this->actingAs($user)
            ->get(route('employer-applications.index'))
            ->assertOk();
    }

    public function test_guest_cannot_view_employer_applications_page(): void
    {
        $this->get(route('employer-applications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_see_only_their_own_applications(): void
    {
        $user = User::factory()->employee()->create();
        $anotherUser = User::factory()->employee()->create();

        $user->employerApplications()->create([
            'company_name' => 'My Company',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $anotherUser->employerApplications()->create([
            'company_name' => 'Private Company',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('employer-applications.index'))
            ->assertOk()
            ->assertSee('My Company')
            ->assertDontSee('Private Company');
    }

    public function test_employee_can_submit_employer_application(): void
    {
        Notification::fake();

        $user = User::factory()->employee()->create();

        Livewire::actingAs($user)
            ->test('pages::employer-applications.index')
            ->set('company_name', 'Acme Inc.')
            ->set('company_website', 'https://example.com')
            ->set('description', 'Software development company.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('employer-applications.index'));

        $this->assertDatabaseHas('employer_applications', [
            'user_id' => $user->id,
            'company_name' => 'Acme Inc.',
            'company_website' => 'https://example.com',
            'status' => EmployerApplicationStatus::Pending->value,
        ]);

        Notification::assertSentTo(
            $user,
            EmployerApplicationReceived::class
        );
    }

    public function test_user_cannot_submit_another_pending_application(): void
    {
        $user = User::factory()->employee()->create();

        $user->employerApplications()->create([
            'company_name' => 'Existing Company',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        Livewire::actingAs($user)
            ->test('pages::employer-applications.index')
            ->set('company_name', 'Another Company')
            ->call('save')
            ->assertHasErrors();

        $this->assertDatabaseCount('employer_applications', 1);
    }

    public function test_user_can_submit_a_new_application_after_rejection(): void
    {
        Notification::fake();

        $user = User::factory()->employee()->create();

        $user->employerApplications()->create([
            'company_name' => 'Rejected Company',
            'status' => EmployerApplicationStatus::Rejected,
        ]);

        Livewire::actingAs($user)
            ->test('pages::employer-applications.index')
            ->set('company_name', 'New Company')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('employer_applications', [
            'user_id' => $user->id,
            'company_name' => 'New Company',
            'company_website' => null,
            'description' => null,
            'status' => EmployerApplicationStatus::Pending->value,
        ]);
        $this->assertDatabaseCount('employer_applications', 2);
    }
}

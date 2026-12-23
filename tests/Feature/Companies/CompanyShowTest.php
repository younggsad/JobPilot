<?php

namespace Tests\Feature\Companies;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_company_page(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
            'website' => 'https://example.com',
            'description' => 'Software development company',
        ]);

        $this->actingAs($user)
            ->get(route('companies.show', $company))
            ->assertOk()
            ->assertSee($company->name)
            ->assertSee($company->website)
            ->assertSee($company->description);
    }

    public function test_guest_cannot_view_company_page(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->get(route('companies.show', $company))
            ->assertRedirect(route('login'));
    }

    public function test_user_cannot_view_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        $this->actingAs($anotherUser)
            ->get(route('companies.show', $company))
            ->assertNotFound();
    }
}

<?php

namespace Tests\Feature\Companies;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_edit_company_page(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->actingAs($user)
            ->get(route('companies.edit', $company))
            ->assertOk();
    }

    public function test_guest_cannot_view_edit_company_page(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->get(route('companies.edit', $company))
            ->assertRedirect(route('login'));
    }

    public function test_owner_can_update_company(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Old Company Name',
            'website' => 'https://old.example.com',
            'description' => 'Old description',
        ]);

        Livewire::actingAs($user)
            ->test('pages::companies.edit', ['company' => $company])
            ->set('name', 'Updated Company Name')
            ->set('website', 'https://new.example.com')
            ->set('description', 'Updated description')
            ->call('update')
            ->assertHasNoErrors()
            ->assertRedirect(route('companies.index'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'user_id' => $user->id,
            'name' => 'Updated Company Name',
            'website' => 'https://new.example.com',
            'description' => 'Updated description',
        ]);
    }

    public function test_user_cannot_view_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        $this->actingAs($anotherUser)
            ->get(route('companies.edit', $company))
            ->assertNotFound();
    }

    public function test_user_cannot_update_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        Livewire::actingAs($anotherUser)
            ->test('pages::companies.edit', ['company' => $company])
            ->assertStatus(404);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'user_id' => $owner->id,
            'name' => 'Private Company',
        ]);
    }

    public function test_company_name_is_required_when_updating(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        Livewire::actingAs($user)
            ->test('pages::companies.edit', ['company' => $company])
            ->set('name', '')
            ->call('update')
            ->assertHasErrors([
                'name' => 'required',
            ]);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Acme Corporation',
        ]);
    }

    public function test_website_must_be_a_valid_url_when_updating(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
            'website' => 'https://example.com',
        ]);

        Livewire::actingAs($user)
            ->test('pages::companies.edit', ['company' => $company])
            ->set('website', 'not-a-url')
            ->call('update')
            ->assertHasErrors([
                'website' => 'url',
            ]);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'website' => 'https://example.com',
        ]);
    }
}

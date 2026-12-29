<?php

namespace Tests\Feature\Companies;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_view_create_company_page(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->get(route('companies.create'))
            ->assertOk();
    }

    public function test_guest_cannot_view_create_company_page(): void
    {
        $this->get(route('companies.create'))
            ->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_company(): void
    {
        $user = User::factory()->employer()->create();

        $this->actingAs($user);

        $this->post(route('companies.store'), [
            'name' => 'Acme Corporation',
            'website' => 'https://example.com',
            'description' => 'Software development company',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('companies.index'));

        $this->assertDatabaseHas('companies', [
            'user_id' => $user->id,
            'name' => 'Acme Corporation',
            'website' => 'https://example.com',
            'description' => 'Software development company',
        ]);
    }

    public function test_company_name_is_required(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->post(route('companies.store'), [
            'name' => '',
        ])
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('companies', 0);
    }

    public function test_website_must_be_a_valid_url(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->post(route('companies.store'), [
            'name' => 'Acme Corporation',
            'website' => 'not-a-url',
        ])
            ->assertSessionHasErrors(['website']);

        $this->assertDatabaseCount('companies', 0);
    }
}

<?php

namespace Tests\Feature\Companies;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $user = User::factory()->employer()->create();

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

        $this->actingAs($user)
            ->put(route('companies.update', $company), [
                'name' => 'Updated Company Name',
                'website' => 'https://new.example.com',
                'description' => 'Updated description',
            ])
            ->assertSessionHasNoErrors()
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

        $this->actingAs($anotherUser)
            ->put(route('companies.update', $company), [])->assertNotFound();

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

        $this->actingAs($user)
            ->put(route('companies.update', $company), [
                'name' => '',
            ])
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => 'Acme Corporation',
        ]);
    }

    public function test_website_must_be_a_valid_url_when_updating(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
            'website' => 'https://example.com',
        ]);

        $this->actingAs($user)
            ->put(route('companies.update', $company), [
                'name' => 'Acme Corporation',
                'website' => 'not-a-url',
            ])
            ->assertSessionHasErrors(['website']);

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'website' => 'https://example.com',
        ]);
    }

    public function test_blocked_company_cannot_be_modified_by_owner_or_deleted_through_admin_route(): void
    {
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $company->forceFill(['blocked_at' => now()])->save();

        $this->actingAs($owner)->put(route('companies.update', $company), ['name' => 'Changed'])->assertNotFound();
        $this->delete(route('companies.destroy', $company))->assertNotFound();
        $this->delete(route('admin.companies.destroy', $company))->assertForbidden();
        $this->assertSame('Acme', $company->refresh()->name);
        $this->actingAs(User::factory()->admin()->create())->delete(route('admin.companies.destroy', $company))
            ->assertRedirect(route('admin.companies.index'));
        $this->assertModelMissing($company);
    }
}

<?php

namespace Tests\Feature\Companies;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CompanyDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_company(): void
    {
        $user = User::factory()->employer()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        Livewire::actingAs($user)
            ->test('pages::companies.show', ['company' => $company])
            ->call('delete')
            ->assertRedirect(route('companies.index'));

        $this->assertDatabaseMissing('companies', [
            'id' => $company->id,
        ]);
    }

    public function test_user_cannot_delete_another_users_company(): void
    {
        $owner = User::factory()->employer()->create();
        $anotherUser = User::factory()->employer()->create();

        $company = $owner->companies()->create([
            'name' => 'Private Company',
        ]);

        $this->actingAs($anotherUser)
            ->get(route('companies.show', $company))
            ->assertNotFound();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'user_id' => $owner->id,
            'name' => 'Private Company',
        ]);
    }

    public function test_guest_cannot_delete_company(): void
    {
        $user = User::factory()->create();

        $company = $user->companies()->create([
            'name' => 'Acme Corporation',
        ]);

        $this->get(route('companies.show', $company))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
        ]);
    }
}

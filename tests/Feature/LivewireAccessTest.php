<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_access_is_checked_again_on_livewire_updates(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])->map(fn (string $encoded) => html_entity_decode($encoded))
            ->first(fn (string $json) => str_contains($json, 'admin.users.index'));
        $this->assertIsString($snapshot);
        $payload = ['components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]]];
        $this->withHeader('X-Livewire', 'true')->postJson(Livewire::getUpdateUri(), $payload)->assertOk();

        Livewire::flushState();
        $admin->forceFill(['role' => UserRole::Employee])->save();
        $this->postJson(Livewire::getUpdateUri(), $payload)->assertForbidden();
    }
}

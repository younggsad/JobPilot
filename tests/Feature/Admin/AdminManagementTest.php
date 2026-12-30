<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Admin\SetCompanyBlockedService;
use App\Services\Admin\SetUserBlockedService;
use App\Services\Company\DeleteCompanyService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{string, array<string, mixed>}> */
    public static function deniedCommands(): iterable
    {
        foreach (['user', 'company', 'delete'] as $command) {
            yield "$command demoted" => [$command, ['role' => UserRole::Employer]];
            yield "$command blocked" => [$command, ['blocked_at' => '2026-01-01']];
            yield "$command unverified" => [$command, ['email_verified_at' => null]];
        }
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('deniedCommands')]
    public function test_commands_recheck_actor_even_with_another_admin_signed_in(string $command, array $changes): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $actor = User::factory()->admin()->create();
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $actor->fresh()->forceFill($changes)->save();

        try {
            match ($command) {
                'user' => app(SetUserBlockedService::class)->execute($actor, $owner, true),
                'company' => app(SetCompanyBlockedService::class)->execute($actor, $company, true),
                'delete' => app(DeleteCompanyService::class)->executeAsAdmin($actor, $company),
            };
            $this->fail('A stale administrator was authorized.');
        } catch (AuthorizationException) {
            $this->assertNull($owner->refresh()->blocked_at);
            $this->assertNull($company->refresh()->blocked_at);
        }
    }

    public function test_target_promoted_to_admin_cannot_be_blocked(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->employee()->create();
        $target->fresh()->forceFill(['role' => UserRole::Admin])->save();

        $this->expectException(AuthorizationException::class);
        app(SetUserBlockedService::class)->execute($actor, $target, true);
    }

    public function test_repeated_blocks_preserve_original_timestamp_without_a_session(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();
        $owner = User::factory()->employer()->create();
        $company = $owner->companies()->create(['name' => 'Acme']);
        $users = app(SetUserBlockedService::class);
        $companies = app(SetCompanyBlockedService::class);
        $firstUser = $users->execute($admin, $owner, true);
        $firstCompany = $companies->execute($admin, $company, true);

        $this->travel(1)->hours();
        $this->assertEquals($firstUser->refresh()->blocked_at, $users->execute($other, $owner, true)->blocked_at);
        $this->assertEquals($firstCompany->refresh()->blocked_at, $companies->execute($other, $company, true)->blocked_at);
        app(DeleteCompanyService::class)->executeAsAdmin($other, $company);
        $this->expectException(ModelNotFoundException::class);
        $companies->execute($admin, $company, false);
    }
}

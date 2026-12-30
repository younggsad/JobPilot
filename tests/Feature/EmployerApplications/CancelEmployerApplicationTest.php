<?php

namespace Tests\Feature\EmployerApplications;

use App\Actions\EmployerApplication\CancelEmployerApplication;
use App\Enums\EmployerApplicationStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CancelEmployerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_losing_verified_access_prevents_cancellation(): void
    {
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme',
            'status' => EmployerApplicationStatus::Pending,
        ]);
        $user->fresh()->forceFill(['email_verified_at' => null])->save();

        $this->expectException(HttpException::class);
        app(CancelEmployerApplication::class)->execute($user, $application);
    }

    public function test_owner_can_cancel_pending_application_once(): void
    {
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme',
            'status' => EmployerApplicationStatus::Pending,
        ]);
        $action = app(CancelEmployerApplication::class);

        $action->execute($user, $application);

        $this->assertSame(EmployerApplicationStatus::Cancelled, $application->fresh()->status);

        $this->expectException(ValidationException::class);
        $action->execute($user, $application);
    }

    public function test_reviewed_application_cannot_be_cancelled_from_stale_component_state(): void
    {
        $user = User::factory()->employee()->create();
        $application = $user->employerApplications()->create([
            'company_name' => 'Acme',
            'status' => EmployerApplicationStatus::Pending,
        ]);
        $staleApplication = $application->fresh();
        $application->update(['status' => EmployerApplicationStatus::Approved]);

        $this->expectException(ValidationException::class);
        app(CancelEmployerApplication::class)->execute($user, $staleApplication);
    }

    public function test_other_user_cannot_cancel_application(): void
    {
        $owner = User::factory()->employee()->create();
        $other = User::factory()->employee()->create();
        $application = $owner->employerApplications()->create([
            'company_name' => 'Acme',
            'status' => EmployerApplicationStatus::Pending,
        ]);

        $this->expectException(HttpException::class);
        app(CancelEmployerApplication::class)->execute($other, $application);
    }
}

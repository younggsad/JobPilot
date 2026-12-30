<?php

namespace Tests\Feature\Settings;

use App\Actions\Account\DeleteAccount;
use App\Models\User;
use App\Notifications\EmployerApplicationReceived;
use App\Services\Resume\ReplaceResumeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($user = User::factory()->create());

        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'test@example.com')
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $user->refresh();

        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_is_stored_in_lowercase_so_the_user_can_still_log_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'Test@Example.com')
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertEquals('test@example.com', $user->refresh()->email);

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'Test@Example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_email_must_be_unique_regardless_of_case(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', 'Taken@Example.com')
            ->call('updateProfileInformation')
            ->assertHasErrors(['email']);
    }

    public function test_email_verification_status_is_unchanged_when_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.profile')
            ->set('name', 'Test User')
            ->set('email', $user->email)
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->notifyNow(new EmployerApplicationReceived(1, 'Acme'), ['database']);
        $other->notifyNow(new EmployerApplicationReceived(2, 'Other'), ['database']);
        $user->notifications()->firstOrFail()->markAsRead();
        $user->notifyNow(new EmployerApplicationReceived(3, 'Acme'), ['database']);

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'password')
            ->call('deleteUser');

        $response
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertNull($user->fresh());
        $this->assertSame(0, $user->notifications()->count());
        $this->assertSame(1, $other->notifications()->count());
        $this->assertFalse(auth()->check());
    }

    public function test_deleting_account_removes_the_pdf_replaced_after_opening_the_modal(): void
    {
        $disk = Storage::fake('local');
        $disk->put('resumes/old.pdf', 'old');
        $user = User::factory()->employee()->create(['resume_path' => 'resumes/old.pdf']);
        $modal = Livewire::actingAs($user)->test('pages::settings.delete-user-modal')
            ->set('password', 'password');
        (new ReplaceResumeService)->replace($user, UploadedFile::fake()->createWithContent('new.pdf', 'new'));
        $latest = $user->fresh()->resume_path;
        $disk->assertExists($latest);

        $modal->call('deleteUser')->assertHasNoErrors()->assertRedirect('/');

        $this->assertModelMissing($user);
        $disk->assertMissing($latest);
        $this->assertGuest();
    }

    public function test_rolling_back_account_deletion_keeps_the_pdf_and_notifications(): void
    {
        $disk = Storage::fake('local');
        $disk->put('resumes/current.pdf', 'current');
        $user = User::factory()->employee()->create(['resume_path' => 'resumes/current.pdf']);
        $user->notifyNow(new EmployerApplicationReceived(1, 'Acme'), ['database']);

        DB::beginTransaction();
        try {
            (new DeleteAccount)->execute($user);
            $this->assertModelMissing($user);
            $this->assertSame(0, $user->notifications()->count());
            $disk->assertExists('resumes/current.pdf');
        } finally {
            DB::rollBack();
        }

        $restored = User::findOrFail($user->id);
        $this->assertSame(1, $restored->notifications()->count());
        $disk->assertExists($restored->resume_path);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = Livewire::test('pages::settings.delete-user-modal')
            ->set('password', 'wrong-password')
            ->call('deleteUser');

        $response->assertHasErrors(['password']);

        $this->assertNotNull($user->fresh());
    }
}

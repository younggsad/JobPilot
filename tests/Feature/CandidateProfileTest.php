<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\CandidateProfile\UpdateCandidateProfile;
use App\Services\Resume\ReplaceResumeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CandidateProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_resume_download_survives_deletion_but_new_requests_return_not_found(): void
    {
        $disk = Storage::fake('local');
        $path = 'resumes/download.pdf';
        $pdf = "%PDF-1.4\nOriginal resume\n%%EOF";
        $disk->put($path, $pdf);
        $candidate = User::factory()->employee()->create(['resume_path' => $path]);
        $url = route('resumes.download', $candidate);

        $response = $this->actingAs($candidate)->get($url)->assertOk()->assertDownload('resume.pdf')
            ->assertHeader('Content-Length', (string) strlen($pdf));

        // Interleave cleanup with the download before Symfony runs its callback.
        (new ReplaceResumeService)->delete($candidate);
        $disk->assertMissing($path);
        $this->get($url)->assertNotFound();

        $response->assertStreamedContent($pdf);
    }

    public function test_open_resume_download_keeps_original_bytes_after_replacement(): void
    {
        $disk = Storage::fake('local');
        $path = 'resumes/original.pdf';
        $original = "%PDF-1.4\nOriginal resume\n%%EOF";
        $replacement = "%PDF-1.4\nUpdated resume with more detail\n%%EOF";
        $disk->put($path, $original);
        $candidate = User::factory()->employee()->create(['resume_path' => $path]);
        $url = route('resumes.download', $candidate);

        $response = $this->actingAs($candidate)->get($url)->assertOk()->assertDownload('resume.pdf')
            ->assertHeader('Content-Length', (string) strlen($original));

        (new ReplaceResumeService)->replace($candidate, UploadedFile::fake()->createWithContent('new.pdf', $replacement));
        $disk->assertMissing($path);
        $response->assertStreamedContent($original);
        $this->get($url)->assertOk()->assertDownload('resume.pdf')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Length', (string) strlen($replacement))
            ->assertStreamedContent($replacement);
    }

    public function test_candidate_can_update_profile_and_manage_private_pdf(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->employee()->create();

        Livewire::actingAs($candidate)->test('pages::candidate-profile')
            ->set('name', 'Candidate Name')
            ->set('city', 'Berlin')
            ->set('skills', 'Laravel')
            ->set('resume_text', 'Experience building applications')
            ->set('resumeUpload', UploadedFile::fake()->create('resume.pdf', 100, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $candidate->refresh();
        $this->assertSame('Berlin', $candidate->city);
        Storage::disk('local')->assertExists($candidate->resume_path);
        $this->actingAs($candidate)->get(route('resumes.download', $candidate))
            ->assertOk()->assertDownload('resume.pdf');

        $oldPath = $candidate->resume_path;
        Livewire::actingAs($candidate)->test('pages::candidate-profile')
            ->set('resumeUpload', UploadedFile::fake()->create('new-resume.pdf', 100, 'application/pdf'))
            ->call('save')->assertHasNoErrors();
        $candidate->refresh();
        $this->assertNotSame($oldPath, $candidate->resume_path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($candidate->resume_path);

        $currentPath = $candidate->resume_path;
        Livewire::actingAs($candidate)->test('pages::candidate-profile')->call('deleteResume')
            ->assertDontSee('Delete PDF');
        Storage::disk('local')->assertMissing($currentPath);
        $this->assertNull($candidate->fresh()->resume_path);
    }

    public function test_saving_text_preserves_a_pdf_replaced_since_the_form_was_opened(): void
    {
        Storage::fake('local')->put('resumes/latest.pdf', 'latest');
        $candidate = User::factory()->employee()->create(['resume_path' => 'resumes/old.pdf']);
        $form = Livewire::actingAs($candidate)->test('pages::candidate-profile');
        $candidate->fresh()->forceFill(['resume_path' => 'resumes/latest.pdf'])->save();

        $form->set('city', 'Berlin')->call('save')->assertHasNoErrors();

        $this->assertSame('Berlin', $candidate->fresh()->city);
        $this->assertSame('resumes/latest.pdf', $candidate->fresh()->resume_path);
        Storage::disk('local')->assertExists('resumes/latest.pdf');
    }

    public function test_non_pdf_upload_is_rejected(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->employee()->create();

        $form = Livewire::actingAs($candidate)->test('pages::candidate-profile')
            ->set('resumeUpload', UploadedFile::fake()->create('resume.txt', 10, 'text/plain'))
            ->call('save')->assertHasErrors(['resumeUpload']);

        $error = $form->errors()->first('resumeUpload');
        $this->assertSame(1, substr_count(strip_tags($form->html()), $error));
        $this->assertNull($candidate->fresh()->resume_path);
    }

    public function test_deleting_account_removes_private_pdf(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->employee()->create();
        Storage::disk('local')->put('resumes/candidate.pdf', '%PDF-1.4');
        $candidate->forceFill(['resume_path' => 'resumes/candidate.pdf'])->save();

        $candidate->delete();

        Storage::disk('local')->assertMissing('resumes/candidate.pdf');
    }

    public function test_only_employer_with_own_application_can_see_current_profile_and_pdf(): void
    {
        Storage::fake('local');
        $owner = User::factory()->employer()->create();
        $stranger = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create();
        $job = $owner->companies()->create(['name' => 'Acme'])->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software',
            'employment_type' => 'full_time', 'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
        $application = $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        Storage::disk('local')->put('resumes/candidate.pdf', '%PDF-1.4');
        $candidate->forceFill(['resume_path' => 'resumes/candidate.pdf', 'skills' => 'Laravel'])->save();

        $this->actingAs($owner)->get(route('incoming-applications.show', $application))
            ->assertOk()
            ->assertSee('Laravel')
            ->assertSeeTextInOrder(['Resume text', 'Not provided', 'View resume PDF']);
        $this->get(route('resumes.download', $candidate))->assertOk()->assertDownload('resume.pdf');
        $this->actingAs($stranger)->get(route('resumes.download', $candidate))->assertNotFound();
        $this->get(route('incoming-applications.show', $application))->assertNotFound();

        $candidate->forceFill(['skills' => 'Livewire'])->save();
        $this->actingAs($owner)->get(route('incoming-applications.show', $application))->assertSee('Livewire');
    }

    public function test_employer_cannot_download_resume_when_only_application_is_for_blocked_company(): void
    {
        Storage::fake('local');
        $owner = User::factory()->employer()->create();
        $candidate = User::factory()->employee()->create(['resume_path' => 'resumes/candidate.pdf']);
        Storage::disk('local')->put('resumes/candidate.pdf', '%PDF-1.4');
        $company = $owner->companies()->create(['name' => 'Acme']);
        $job = $company->jobs()->create([
            'title' => 'Developer', 'description' => 'Build software',
            'employment_type' => 'full_time', 'workplace_type' => 'remote',
            'status' => JobStatus::Published,
        ]);
        $candidate->jobApplications()->create(['job_id' => $job->id, 'cover_letter' => 'Hello']);
        $company->forceFill(['blocked_at' => now()])->save();

        $this->actingAs($owner)->get(route('resumes.download', $candidate))->assertNotFound();
    }

    public function test_candidate_cannot_download_resume_without_a_path(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->employee()->create(['resume_path' => null]);

        $this->actingAs($candidate)->get(route('resumes.download', $candidate))->assertNotFound();
    }

    public function test_candidate_cannot_download_resume_when_file_is_missing(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->employee()->create(['resume_path' => 'resumes/missing.pdf']);

        $this->actingAs($candidate)->get(route('resumes.download', $candidate))->assertNotFound();
    }

    /** @return iterable<string, array{bool, array<string, mixed>}> */
    public static function deniedUpdates(): iterable
    {
        foreach ([true, false] as $upload) {
            $mode = $upload ? 'PDF' : 'text';
            yield "$mode blocked" => [$upload, ['blocked_at' => '2026-01-01']];
            yield "$mode unverified" => [$upload, ['email_verified_at' => null]];
            yield "$mode role changed" => [$upload, ['role' => UserRole::Employer]];
        }
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('deniedUpdates')]
    public function test_stale_candidate_cannot_change_profile(bool $upload, array $changes): void
    {
        $disk = Storage::fake('local');
        $disk->put('resumes/original.pdf', 'original');
        $candidate = User::factory()->employee()->create(['resume_path' => 'resumes/original.pdf']);
        $candidate->fresh()->forceFill($changes)->save();

        try {
            app(UpdateCandidateProfile::class)->execute($candidate, ['name' => 'Changed'],
                $upload ? UploadedFile::fake()->create('new.pdf', 10, 'application/pdf') : null);
            $this->fail('Expected access to be denied.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertSame($candidate->name, $candidate->fresh()->name);
        $this->assertSame('resumes/original.pdf', $candidate->fresh()->resume_path);
        $this->assertSame(['resumes/original.pdf'], $disk->files('resumes'));
        $this->assertSame('original', $disk->get('resumes/original.pdf'));
    }

    public function test_both_modes_apply_only_profile_fields_and_preserve_zero_strings(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->employee()->create(['city' => 'Berlin']);
        foreach ([null, UploadedFile::fake()->create('new.pdf', 10, 'application/pdf')] as $file) {
            $name = $file ? 'With PDF' : 'Text only';
            app(UpdateCandidateProfile::class)->execute($candidate, [
                'name' => $name, 'city' => '', 'skills' => '0', 'contact_details' => 'Contact',
                'experience_summary' => 'Experience', 'resume_text' => 'Resume',
                'role' => 'admin', 'resume_path' => 'resumes/foreign.pdf', 'email' => 'other@example.com',
            ], $file);

            $current = $candidate->fresh();
            $this->assertSame([$name, null, '0', 'Contact', 'Experience', 'Resume'], [
                $current->name, $current->city, $current->skills, $current->contact_details,
                $current->experience_summary, $current->resume_text,
            ]);
            $this->assertSame($candidate->email, $current->email);
            $this->assertTrue($current->isEmployee());
            $this->assertNotSame('resumes/foreign.pdf', $current->resume_path);
            $this->assertSame($file !== null, $current->resume_path !== null);
        }
    }

    public function test_oversized_pdf_does_not_save_profile_fields(): void
    {
        $disk = Storage::fake('local');
        $candidate = User::factory()->employee()->create();
        Livewire::actingAs($candidate)->test('pages::candidate-profile')
            ->set('name', 'Changed')
            ->set('resumeUpload', UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'))
            ->call('save')->assertHasErrors(['resumeUpload' => 'max']);
        $this->assertSame($candidate->name, $candidate->fresh()->name);
        $this->assertSame([], $disk->files('resumes'));
    }
}

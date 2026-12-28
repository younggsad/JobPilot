<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\User;
use App\Services\Resume\ReplaceResumeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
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

        Livewire::actingAs($candidate)->test('pages::candidate-profile')
            ->set('resumeUpload', UploadedFile::fake()->create('resume.txt', 10, 'text/plain'))
            ->call('save')->assertHasErrors(['resumeUpload']);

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

        $this->actingAs($owner)->get(route('incoming-applications.show', $application))->assertOk()->assertSee('Laravel');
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
}

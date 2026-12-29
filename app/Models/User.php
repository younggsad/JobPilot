<?php

namespace App\Models;

use App\Enums\EmployerApplicationStatus;
use App\Enums\UserRole;
use App\Notifications\VerifyEmailNotification;
use App\Services\Resume\ResumeFile;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property UserRole $role
 * @property-read Collection<int, Company> $companies
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected static function booted(): void
    {
        static::deleted(function (User $user): void {
            $user->notifications()->delete();

            $path = $user->resume_path;
            if ($path) {
                DB::afterCommit(fn () => rescue(fn () => ResumeFile::deleteIfUnused($path)));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'blocked_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Company, $this>
     */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    /**
     * Get the employer applications submitted by the user.
     *
     * @return HasMany<EmployerApplication, $this>
     */
    public function employerApplications(): HasMany
    {
        return $this->hasMany(EmployerApplication::class);
    }

    /** @return HasMany<JobApplication, $this> */
    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    /** @return BelongsToMany<Job, $this> */
    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(Job::class, 'saved_jobs', 'user_id', 'job_id')->withTimestamps();
    }

    /**
     * Check the user's role
     */
    public function isAdmin(): bool
    {
        return $this->getAttribute('role') === UserRole::Admin;
    }

    public function isActiveAdmin(): bool
    {
        return $this->isAdmin() && $this->hasVerifiedAccess();
    }

    public function isActiveEmployer(): bool
    {
        return $this->isEmployer() && $this->hasVerifiedAccess();
    }

    public function isActiveEmployee(): bool
    {
        return $this->isEmployee() && $this->hasVerifiedAccess();
    }

    private function hasVerifiedAccess(): bool
    {
        return $this->hasVerifiedEmail() && $this->blocked_at === null;
    }

    public function isEmployer(): bool
    {
        return $this->getAttribute('role') === UserRole::Employer;
    }

    public function isEmployee(): bool
    {
        return $this->getAttribute('role') === UserRole::Employee;
    }

    /**
     * Determine whether the user can submit a new employer application.
     */
    public function canSubmitEmployerApplication(): bool
    {
        return $this->isEmployee()
            && $this->blocked_at === null
            && ! $this->employerApplications()
                ->whereIn('status', [
                    EmployerApplicationStatus::Pending->value,
                    EmployerApplicationStatus::Approved->value,
                ])
                ->exists();
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }
}

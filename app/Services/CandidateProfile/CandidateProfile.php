<?php

namespace App\Services\CandidateProfile;

use App\Models\User;

final class CandidateProfile
{
    /**
     * Call inside the transaction that saves the candidate.
     *
     * @param  array<string, string|null>  $fields
     */
    public static function lockAndFill(User $actor, array $fields): User
    {
        $candidate = User::query()->lockForUpdate()->findOrFail($actor->id);
        abort_unless($candidate->isEmployee() && $candidate->hasVerifiedEmail() && $candidate->blocked_at === null, 403);

        $profile = array_intersect_key($fields, array_flip([
            'name', 'city', 'contact_details', 'experience_summary', 'skills', 'resume_text',
        ]));

        return $candidate->forceFill(array_map(
            static fn (?string $value): ?string => $value === '' ? null : $value,
            $profile,
        ));
    }
}

<?php

namespace App\Services\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class SetUserBlockedService
{
    public function execute(User $actor, User $user, bool $blocked): User
    {
        return DB::transaction(function () use ($actor, $user, $blocked): User {
            // Lock in a stable order even when two admins target each other.
            $users = User::query()->whereKey([$actor->id, $user->id])->orderBy('id')->lockForUpdate()->get();
            $actor = $users->findOrFail($actor->id);
            $user = $users->findOrFail($user->id);
            Gate::forUser($actor)->authorize('setBlocked', $user);

            if (($user->blocked_at !== null) !== $blocked) {
                $user->forceFill(['blocked_at' => $blocked ? now() : null])->save();
            }

            return $user;
        });
    }
}

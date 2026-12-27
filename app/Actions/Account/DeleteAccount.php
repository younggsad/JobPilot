<?php

namespace App\Actions\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DeleteAccount
{
    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);

            if (! $current->delete()) {
                throw new RuntimeException('Could not delete the account.');
            }
        });
    }
}

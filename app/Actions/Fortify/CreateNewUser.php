<?php

namespace App\Actions\Fortify;

use App\Actions\EmployerApplication\CreateEmployerApplication;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'role' => [
                'required',
                Rule::in([
                    UserRole::Employee->value,
                    UserRole::Employer->value,
                ]),
            ],
            'company_name' => [
                Rule::requiredIf(($input['role'] ?? null) === UserRole::Employer->value),
                'string',
                'max:255',
            ],
            'company_website' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        return DB::transaction(function () use ($input): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->role = UserRole::Employee;
            $user->save();

            if ($input['role'] === UserRole::Employer->value) {
                app(CreateEmployerApplication::class)->execute($user, [
                    'company_name' => $input['company_name'],
                    'company_website' => $input['company_website'] ?? null,
                    'description' => $input['description'] ?? null,
                ]);
            }

            return $user;
        });
    }
}

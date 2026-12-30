<?php

namespace App\Actions\Fortify;

use App\Actions\EmployerApplication\CreateEmployerApplication;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Dto\EmployerApplication\EmployerApplicationData;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly CreateEmployerApplication $applications) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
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

        return DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->role = UserRole::Employee;
            $user->save();

            if ($validated['role'] === UserRole::Employer->value) {
                $this->applications->execute($user, EmployerApplicationData::fromValidated($validated), duringRegistration: true);
            }

            return $user;
        });
    }
}

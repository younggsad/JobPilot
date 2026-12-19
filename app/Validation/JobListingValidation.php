<?php

namespace App\Validation;

use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class JobListingValidation
{
    /**
     * @return array<string, list<string|Enum|Exists>>
     */
    public static function rules(int $ownerId): array
    {
        return [
            'company_id' => [
                'required',
                'integer',
                Rule::exists('companies', 'id')->where('user_id', $ownerId),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'location' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'workplace_type' => ['required', Rule::enum(WorkplaceType::class)],
            'salary_not_specified' => ['required', 'boolean'],
            'salary_min' => [
                'bail', 'nullable', 'required_unless:salary_not_specified,true', 'numeric',
                'min:0', 'max:99999999.99', 'decimal:0,2',
            ],
            'salary_max' => [
                'bail', 'nullable', 'required_unless:salary_not_specified,true', 'numeric',
                'min:0', 'max:99999999.99', 'decimal:0,2', 'gte:salary_min',
            ],
            'currency' => [
                'bail', 'nullable', 'required_unless:salary_not_specified,true',
                'string', 'size:3', 'alpha:ascii',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'salary_min.required_unless' => 'Enter the minimum salary or select Salary not specified.',
            'salary_max.required_unless' => 'Enter the maximum salary or select Salary not specified.',
            'salary_max.gte' => 'Maximum salary must be at least the minimum salary.',
            'currency.required_unless' => 'Enter a currency when a salary range is specified.',
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function normalize(array $attributes): array
    {
        if (($attributes['salary_not_specified'] ?? false) === true) {
            $attributes['salary_min'] = null;
            $attributes['salary_max'] = null;
            $attributes['currency'] = null;
        }

        foreach (['location', 'salary_min', 'salary_max', 'currency'] as $field) {
            if (is_string($attributes[$field] ?? null)) {
                $value = trim($attributes[$field]);
                $attributes[$field] = $value === '' ? null : $value;
            }
        }

        if (is_string($attributes['currency'] ?? null)) {
            $attributes['currency'] = strtoupper($attributes['currency']);
        }

        return $attributes;
    }
}

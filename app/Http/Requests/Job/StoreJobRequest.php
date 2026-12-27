<?php

namespace App\Http\Requests\Job;

use App\Dto\Job\CreateJobDto;
use App\Validation\JobListingValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class StoreJobRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $data = $this->only(['location', 'salary_min', 'salary_max', 'currency']);
        $flag = $this->input('salary_not_specified', false);
        $data['salary_not_specified'] = match ($flag) {
            '1', 1 => true,
            '0', 0 => false,
            default => $flag,
        };

        $this->merge(JobListingValidation::normalize($data));
    }

    /** @return array<string, list<string|Enum|Exists>> */
    public function rules(): array
    {
        return JobListingValidation::rules($this->user()->id);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return JobListingValidation::messages();
    }

    public function toDto(): CreateJobDto
    {
        return CreateJobDto::fromValidated([
            'company_id' => $this->validated('company_id'),
            'title' => $this->validated('title'),
            'description' => $this->validated('description'),
            'location' => $this->validated('location'),
            'employment_type' => $this->validated('employment_type'),
            'workplace_type' => $this->validated('workplace_type'),
            'salary_min' => $this->validated('salary_min'),
            'salary_max' => $this->validated('salary_max'),
            'currency' => $this->validated('currency'),
        ]);
    }
}

<?php

namespace App\Http\Requests\Job;

use App\Enums\JobStatus;
use App\Models\Job;

class UpdateJobRequest extends JobListingRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('job'));
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        /** @var Job $job */
        $job = $this->route('job');
        if ($job->status !== JobStatus::Draft) {
            $this->mergeIfMissing(['company_id' => $job->company_id]);
        }
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'original_company_id' => ['required', 'integer'],
        ];
    }
}

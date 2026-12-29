<?php

namespace App\Http\Requests\Company;

use App\Dto\Company\CompanyData;
use Illuminate\Foundation\Http\FormRequest;

abstract class CompanyRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function toDto(): CompanyData
    {
        return new CompanyData($this->validated('name'), $this->validated('website'), $this->validated('description'));
    }
}

<?php

namespace App\Http\Requests\Company;

use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

class UpdateCompanyRequest extends CompanyRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('company'));
    }
}

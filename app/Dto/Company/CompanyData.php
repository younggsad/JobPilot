<?php

namespace App\Dto\Company;

final readonly class CompanyData
{
    public function __construct(
        public string $name,
        public ?string $website,
        public ?string $description,
    ) {}

    /** @return array{name: string, website: ?string, description: ?string} */
    public function attributes(): array
    {
        return ['name' => $this->name, 'website' => $this->website, 'description' => $this->description];
    }
}

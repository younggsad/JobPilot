<?php

namespace App\Dto\EmployerApplication;

final readonly class EmployerApplicationData
{
    public function __construct(
        public string $companyName,
        public ?string $companyWebsite = null,
        public ?string $description = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromValidated(array $data): self
    {
        return new self(
            $data['company_name'],
            filled($data['company_website'] ?? null) ? $data['company_website'] : null,
            filled($data['description'] ?? null) ? $data['description'] : null,
        );
    }
}

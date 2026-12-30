<?php

namespace Tests\Unit;

use App\Dto\Job\JobFiltersDto;
use App\Enums\EmploymentType;
use App\Enums\WorkplaceType;
use PHPUnit\Framework\TestCase;

class JobFiltersDtoTest extends TestCase
{
    public function test_it_trims_text_and_maps_valid_types(): void
    {
        $filters = JobFiltersDto::fromInput(
            search: '  PHP 100%_! ',
            location: ' New York ',
            employmentType: 'part_time',
            workplaceType: 'hybrid',
        );

        $this->assertSame('PHP 100%_!', $filters->search);
        $this->assertSame('New York', $filters->location);
        $this->assertSame(EmploymentType::PartTime, $filters->employmentType);
        $this->assertSame(WorkplaceType::Hybrid, $filters->workplaceType);
    }

    public function test_it_limits_text_to_100_characters_before_trimming(): void
    {
        $search = str_repeat('я', 99);
        $location = str_repeat('市', 98);

        $filters = JobFiltersDto::fromInput(' '.$search.'X', '  '.$location.'Y', '', '');

        $this->assertSame($search, $filters->search);
        $this->assertSame($location, $filters->location);
    }

    public function test_blank_input_leaves_all_filters_empty(): void
    {
        $filters = JobFiltersDto::fromInput('  ', '', '', '');

        $this->assertSame('', $filters->search);
        $this->assertSame('', $filters->location);
        $this->assertNull($filters->employmentType);
        $this->assertNull($filters->workplaceType);
    }

    public function test_unknown_types_are_ignored(): void
    {
        $filters = JobFiltersDto::fromInput('', '', 'remote', 'full_time');

        $this->assertNull($filters->employmentType);
        $this->assertNull($filters->workplaceType);
    }
}

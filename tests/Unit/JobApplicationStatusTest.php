<?php

namespace Tests\Unit;

use App\Enums\JobApplicationStatus;
use PHPUnit\Framework\TestCase;

class JobApplicationStatusTest extends TestCase
{
    public function test_only_agreed_transitions_are_allowed(): void
    {
        $allowed = [
            'submitted' => ['in_review', 'rejected'],
            'in_review' => ['interview', 'rejected'],
            'interview' => ['offer', 'rejected'],
            'offer' => [],
            'rejected' => [],
        ];

        foreach (JobApplicationStatus::cases() as $current) {
            foreach (JobApplicationStatus::cases() as $next) {
                $expected = in_array($next->value, $allowed[$current->value], true);

                $this->assertSame(
                    $expected,
                    $current->canTransitionTo($next),
                    "{$current->value} → {$next->value}",
                );
            }
        }
    }
}

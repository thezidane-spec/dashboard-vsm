<?php

namespace Tests\Unit;

use App\Models\Project;
use Tests\TestCase;

class ProjectEffectiveDueDateTest extends TestCase
{
    public function test_effective_due_date_falls_back_to_the_original_due_date(): void
    {
        $project = new Project(['due_date' => '2026-03-15']);

        $this->assertSame('2026-03-15', $project->effective_due_date->format('Y-m-d'));
    }

    public function test_revision_is_effective_without_changing_the_original_due_date(): void
    {
        $project = new Project([
            'due_date' => '2026-03-15',
            'due_date_revision' => '2026-03-25',
        ]);

        $this->assertSame('2026-03-25', $project->effective_due_date->format('Y-m-d'));
        $this->assertSame('2026-03-15', $project->due_date->format('Y-m-d'));
    }

    public function test_plan_progress_uses_the_revision_when_available(): void
    {
        $project = new Project([
            'contract_review' => '2026-03-01',
            'due_date' => '2026-03-11',
            'due_date_revision' => '2026-03-21',
        ]);

        $this->assertSame(50, $project->planProgressOn('2026-03-11'));
    }
}

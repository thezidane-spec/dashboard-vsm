<?php

namespace Tests\Unit;

use App\Models\Project;
use Tests\TestCase;

class ProjectStatusLabelTest extends TestCase
{
    public function test_completed_project_labels_keep_the_existing_status_codes(): void
    {
        $onTime = Project::resolveStatus(100, '2026-03-15', 100, '2026-03-15');
        $delayed = Project::resolveStatus(100, '2026-03-15', 100, '2026-03-16');

        $this->assertSame('ON_TRACK', $onTime['code']);
        $this->assertSame('CLOSED ON TIME', $onTime['label']);
        $this->assertSame('CLOSED_LATE', $delayed['code']);
        $this->assertSame('CLOSED DELAYED', $delayed['label']);
    }

    public function test_fully_complete_progress_uses_the_closed_on_time_label(): void
    {
        $status = Project::resolveStatus(100);

        $this->assertSame('ON_TRACK', $status['code']);
        $this->assertSame('CLOSED ON TIME', $status['label']);
    }
}

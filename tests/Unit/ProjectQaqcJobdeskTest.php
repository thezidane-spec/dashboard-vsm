<?php

namespace Tests\Unit;

use App\Http\Controllers\ReportController;
use App\Models\Project;
use Tests\TestCase;

class ProjectQaqcJobdeskTest extends TestCase
{
    public function test_qaqc_labels_are_updated_and_customer_inspection_is_removed(): void
    {
        $expectedLabels = [
            'task_qa_load_test' => 'Dimension Inspection',
            'task_welding_report' => 'Welding Inspection',
            'task_painting_report' => 'Painting Inspection',
            'task_galvanized_report' => 'Galvanized Inspection',
        ];

        foreach ($expectedLabels as $taskKey => $label) {
            $this->assertSame($label, Project::$qaqcTaskInfo[$taskKey]['name']);
            $this->assertSame($label, ReportController::$qaqcLabels[$taskKey]);
        }

        $this->assertArrayNotHasKey('task_inspection_customer', Project::$qaqcTasks);
        $this->assertArrayNotHasKey('task_inspection_customer', Project::$qaqcTaskInfo);
        $this->assertArrayNotHasKey('task_inspection_customer', ReportController::$qaqcLabels);
        $this->assertEqualsWithDelta(Project::QAQC_TOTAL, array_sum(Project::$qaqcTasks), 0.0001);
    }
}

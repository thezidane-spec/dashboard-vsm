<?php

namespace Tests\Unit;

use App\Models\Project;
use Tests\TestCase;

class ProjectLateDepartmentsTest extends TestCase
{
    public function test_missing_department_due_dates_are_listed_when_project_is_five_points_behind_plan(): void
    {
        $project = new Project(['plan_progress' => 5]);

        $departments = $project->getLateDepartments();

        $this->assertCount(count(Project::$departmentList), $departments);
        $this->assertSame('no_due_date', $departments[0]['status']);
        $this->assertNull($departments[0]['days_late']);
        $this->assertSame(0.0, $departments[0]['progress']);
    }

    public function test_missing_due_dates_are_not_listed_below_delayed_gap_threshold(): void
    {
        $project = new Project(['plan_progress' => Project::DELAYED_GAP_THRESHOLD - 1]);

        $this->assertSame([], $project->getLateDepartments());
    }

    public function test_finishing_department_is_displayed_as_finish_process(): void
    {
        $project = new Project(['plan_progress' => Project::DELAYED_GAP_THRESHOLD]);

        $department = collect($project->getLateDepartments())
            ->firstWhere('department_key', 'qc');

        $this->assertSame('Finish Process', $department['department_label']);
    }

    public function test_departments_with_a_future_due_date_are_not_added_as_missing(): void
    {
        $project = new Project([
            'plan_progress' => Project::DELAYED_GAP_THRESHOLD,
            'due_date_ppic' => now()->addDay()->toDateString(),
        ]);

        $departments = $project->getLateDepartments();

        $this->assertCount(count(Project::$departmentList) - 1, $departments);
        $this->assertNotContains('ppic', array_column($departments, 'department_key'));
    }
}

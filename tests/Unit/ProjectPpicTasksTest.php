<?php

namespace Tests\Unit;

use App\Models\Project;
use Tests\TestCase;

class ProjectPpicTasksTest extends TestCase
{
    public function test_ppic_tasks_include_vendor_and_progress_report(): void
    {
        $this->assertArrayHasKey('task_vendor', Project::$ppicTasks);
        $this->assertArrayHasKey('task_progress_report', Project::$ppicTasks);
        $this->assertEquals(7, array_sum(Project::$ppicTasks));
    }

    public function test_existing_task_data_falls_back_to_one_ppic_item(): void
    {
        $project = new Project();
        $project->forceFill([
            'task_pr' => 45,
            'start_date_task_pr' => '2026-10-01',
            'due_date_task_pr' => '2026-10-10',
            'last_update_task_pr' => '2026-10-03',
        ]);

        $data = $project->ppicTaskItemData('task_pr');

        $this->assertSame(1, $data['count']);
        $this->assertSame(45.0, $data['items'][0]['progress']);
        $this->assertSame('2026-10-01', $data['items'][0]['start_date']);
        $this->assertSame('2026-10-10', $data['items'][0]['due_date']);
        $this->assertSame('2026-10-03', $data['items'][0]['last_update']);
    }

    public function test_task_progress_uses_the_average_of_active_items(): void
    {
        $project = new Project();
        $project->forceFill([
            'task_pr' => 0,
            'ppic_task_items' => [
                'task_pr' => [
                    'count' => 2,
                    'items' => [
                        ['progress' => 20, 'start_date' => null, 'due_date' => null, 'last_update' => null],
                        ['progress' => 81, 'start_date' => '2026-10-02', 'due_date' => '2026-10-12', 'last_update' => null],
                        ['progress' => 100, 'start_date' => null, 'due_date' => null, 'last_update' => null],
                    ],
                ],
            ],
        ]);

        $this->assertSame(50.5, $project->taskProgressValue('task_pr'));
        $this->assertSame(3, count($project->ppicTaskItemData('task_pr')['items']));
        $this->assertSame('2026-10-12', $project->ppicTaskItemData('task_pr')['items'][1]['due_date']);
    }
}
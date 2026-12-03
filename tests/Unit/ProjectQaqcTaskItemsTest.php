<?php

namespace Tests\Unit;

use App\Models\Project;
use Tests\TestCase;

class ProjectQaqcTaskItemsTest extends TestCase
{
    public function test_legacy_qaqc_progress_and_dates_default_to_internal(): void
    {
        $project = new Project();
        $project->forceFill([
            'task_material_inspection' => 42,
            'start_date_task_material_inspection' => '2026-10-01',
            'due_date_task_material_inspection' => '2026-10-10',
            'last_update_task_material_inspection' => '2026-10-03',
        ]);

        $data = $project->qaqcTaskItemData('task_material_inspection');

        $this->assertSame('internal', $data['mode']);
        $this->assertSame(42.0, $data['items']['internal']['progress']);
        $this->assertSame('2026-10-10', $data['items']['internal']['due_date']);
        $this->assertSame(0.0, $data['items']['customer']['progress']);
        $this->assertSame(42.0, $project->taskProgressValue('task_material_inspection'));
    }

    public function test_both_qaqc_audiences_use_their_own_values_and_average(): void
    {
        $project = new Project();
        $project->forceFill([
            'task_welding_report' => 0,
            'qaqc_task_items' => [
                'task_welding_report' => [
                    'mode' => 'both',
                    'items' => [
                        'internal' => [
                            'progress' => 30,
                            'start_date' => '2026-10-01',
                            'due_date' => '2026-10-10',
                            'last_update' => '2026-10-03',
                        ],
                        'customer' => [
                            'progress' => 90,
                            'start_date' => '2026-10-02',
                            'due_date' => '2026-10-12',
                            'last_update' => '2026-10-05',
                        ],
                    ],
                ],
            ],
        ]);

        $data = $project->qaqcTaskItemData('task_welding_report');

        $this->assertSame('both', $data['mode']);
        $this->assertSame(60.0, $project->taskProgressValue('task_welding_report'));
        $this->assertSame('2026-10-10', $data['items']['internal']['due_date']);
        $this->assertSame('2026-10-12', $data['items']['customer']['due_date']);
    }

    public function test_customer_only_mode_uses_customer_progress_and_dates(): void
    {
        $project = new Project();
        $project->forceFill([
            'task_painting_report' => 80,
            'qaqc_task_items' => [
                'task_painting_report' => [
                    'mode' => 'customer',
                    'items' => [
                        'customer' => [
                            'progress' => 35,
                            'start_date' => '2026-10-02',
                            'due_date' => '2026-10-12',
                            'last_update' => '2026-10-05',
                        ],
                    ],
                ],
            ],
        ]);

        $data = $project->qaqcTaskItemData('task_painting_report');

        $this->assertSame(35.0, $project->taskProgressValue('task_painting_report'));
        $this->assertSame('2026-10-12', $data['items']['customer']['due_date']);
    }
}

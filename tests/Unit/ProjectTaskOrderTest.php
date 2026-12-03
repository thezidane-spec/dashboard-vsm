<?php

namespace Tests\Unit;

use App\Models\Project;
use Tests\TestCase;

class ProjectTaskOrderTest extends TestCase
{
    public function test_task_order_uses_saved_order_and_appends_new_tasks(): void
    {
        $info = [
            'task_first' => ['name' => 'First'],
            'task_second' => ['name' => 'Second'],
            'task_new' => ['name' => 'New'],
        ];

        $ordered = Project::orderTaskInfoByKeys($info, [
            'task_second',
            'task_first',
            'task_removed',
            'task_second',
        ]);

        $this->assertSame(
            ['task_second', 'task_first', 'task_new'],
            array_keys($ordered)
        );
    }
}

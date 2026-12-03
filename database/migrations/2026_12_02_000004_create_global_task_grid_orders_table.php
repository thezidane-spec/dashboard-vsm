<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_grid_orders', function (Blueprint $table) {
            $table->id();
            $table->string('division', 50)->unique();
            $table->json('task_keys');
            $table->timestamps();
        });

        $orders = [];
        if (Schema::hasColumn('projects', 'task_grid_order')) {
            // Promote the first saved order per division to the shared setting.
            foreach (DB::table('projects')->select('task_grid_order')->orderBy('id')->cursor() as $project) {
                $projectOrders = is_array($project->task_grid_order)
                    ? $project->task_grid_order
                    : json_decode((string) $project->task_grid_order, true);

                if (!is_array($projectOrders)) {
                    continue;
                }

                foreach ($projectOrders as $division => $taskKeys) {
                    if (!isset($orders[$division]) && is_array($taskKeys) && $taskKeys !== []) {
                        $orders[$division] = array_values($taskKeys);
                    }
                }
            }
        }

        $now = now();
        foreach ($orders as $division => $taskKeys) {
            DB::table('task_grid_orders')->insert([
                'division' => $division,
                'task_keys' => json_encode($taskKeys),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasColumn('projects', 'task_grid_order')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->dropColumn('task_grid_order');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('projects', 'task_grid_order')) {
            Schema::table('projects', function (Blueprint $table) {
                $table->json('task_grid_order')->nullable();
            });
        }

        if (Schema::hasTable('task_grid_orders')) {
            $orders = DB::table('task_grid_orders')
                ->get(['division', 'task_keys'])
                ->mapWithKeys(fn ($row) => [
                    $row->division => is_array($row->task_keys)
                        ? $row->task_keys
                        : (json_decode((string) $row->task_keys, true) ?? []),
                ])
                ->all();

            DB::table('projects')->update(['task_grid_order' => json_encode($orders)]);
        }

        Schema::dropIfExists('task_grid_orders');
    }
};

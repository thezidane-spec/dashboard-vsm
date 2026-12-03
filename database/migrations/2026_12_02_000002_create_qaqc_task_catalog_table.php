<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qaqc_task_catalog', function (Blueprint $table) {
            $table->string('id', 8)->primary();
            $table->string('name', 120);
            $table->string('description', 300)->default('');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qaqc_task_catalog');
    }
};

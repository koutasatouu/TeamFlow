<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contribution_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('tasks_completed')->default(0);
            $table->unsignedInteger('tasks_on_time')->default(0);
            $table->unsignedInteger('weight_completed')->default(0);
            $table->unsignedInteger('comments_count')->default(0);
            $table->decimal('score', 8, 2)->default(0);
            $table->timestamp('generated_at')->useCurrent();

            $table->unique(['project_id', 'user_id', 'period_start', 'period_end'], 'contribution_snapshots_period_unique');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_snapshots');
    }
};

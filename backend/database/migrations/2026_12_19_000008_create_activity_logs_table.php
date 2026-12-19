<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('subject_type', 50);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('action', 50);
            $table->text('description')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['project_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            // properties memakai jsonb di PostgreSQL
            \Illuminate\Support\Facades\DB::statement(
                'ALTER TABLE activity_logs ALTER COLUMN properties TYPE jsonb USING properties::jsonb'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

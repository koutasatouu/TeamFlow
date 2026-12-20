<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete(); // task yang menunggu
            $table->foreignId('depends_on_task_id')->constrained('tasks')->cascadeOnDelete(); // task prasyarat
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['task_id', 'depends_on_task_id']);
            $table->index('depends_on_task_id');
        });

        // SQLite tidak bisa menambah CHECK lewat ALTER, jadi hanya dipasang di PostgreSQL.
        // Di SQLite (tes), aturan ini dijaga oleh validasi aplikasi.
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement(
                'ALTER TABLE task_dependencies ADD CONSTRAINT task_dependencies_no_self_check CHECK (task_id <> depends_on_task_id)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_dependencies');
    }
};

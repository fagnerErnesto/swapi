<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the search_logs table with all required columns and strategic indexes
     * for performant 90-day date range queries on 1M+ records.
     */
    public function up(): void
    {
        Schema::create('search_logs', function (Blueprint $table) {
            $table->id();
            $table->string('search_type', 100);
            $table->text('query_string');
            $table->boolean('is_truncated')->default(false);
            $table->decimal('execution_time', 10, 2);
            $table->unsignedInteger('result_count')->nullable();
            $table->enum('status', ['success', 'failure', 'timeout'])->default('success');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('error_type', 100)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->string('session_id')->nullable();
            $table->timestamps();

            // Strategic indexes for query performance
            $table->index('created_at', 'idx_created_at');
            $table->index(['search_type', 'created_at'], 'idx_type_time');
            $table->index('user_id', 'idx_user_id');
            $table->index('status', 'idx_status');
            $table->index('execution_time', 'idx_execution_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('search_logs');
    }
};

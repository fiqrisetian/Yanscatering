<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('division_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assigned_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 30)->default('belum_mulai');
            $table->text('division_notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['assigned_user_id', 'status']);
            $table->index('due_date');
        });

        Schema::create('division_task_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('division_task_id')->constrained()->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->string('quantity', 100)->nullable();
            $table->boolean('is_prepared')->default(false);
            $table->timestamp('prepared_at')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['division_task_id', 'is_prepared']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('division_task_items');
        Schema::dropIfExists('division_tasks');
    }
};

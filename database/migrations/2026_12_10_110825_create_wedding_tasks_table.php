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
        Schema::create('wedding_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_assignment_id')
                ->nullable()
                ->constrained('wedding_division_assignments')
                ->nullOnDelete();
            $table->string('title');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('belum_mulai');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['wedding_event_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wedding_tasks');
    }
};

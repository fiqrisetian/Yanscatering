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
        Schema::create('wedding_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('division_assignment_id')
                ->nullable()
                ->constrained('wedding_division_assignments')
                ->nullOnDelete();
            $table->string('item_name', 150);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->boolean('is_brought')->default(false);
            $table->string('return_status', 20)->default('belum_diperiksa');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['wedding_event_id', 'return_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wedding_inventory_items');
    }
};

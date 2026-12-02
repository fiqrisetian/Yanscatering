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
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('participant_count')->nullable();
            $table->text('event_schedule')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->text('item_description')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('item_description');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['participant_count', 'event_schedule']);
        });
    }
};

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
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proof_path')->nullable()->after('notes');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['service_date', 'service_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->date('service_date')->nullable()->after('item_description');
            $table->time('service_time')->nullable()->after('service_date');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('proof_path');
        });
    }
};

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
            $table->date('event_end_date')->nullable()->after('event_date');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->date('service_date')->nullable()->after('item_description');
            $table->time('service_time')->nullable()->after('service_date');
            $table->string('service_label', 100)->nullable()->after('service_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['service_date', 'service_time', 'service_label']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('event_end_date');
        });
    }
};

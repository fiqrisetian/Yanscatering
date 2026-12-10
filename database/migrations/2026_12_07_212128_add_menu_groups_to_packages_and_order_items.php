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
        Schema::table('packages', function (Blueprint $table) {
            $table->json('menu_groups')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->json('selected_menu_groups')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('selected_menu_groups');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('menu_groups');
        });
    }
};

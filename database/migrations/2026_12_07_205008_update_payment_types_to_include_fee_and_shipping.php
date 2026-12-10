<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('type', ['dp', 'tambahan', 'pelunasan', 'fee', 'ongkir'])->change();
        });
    }

    public function down(): void
    {
        if (DB::table('payments')->whereIn('type', ['fee', 'ongkir'])->exists()) {
            throw new RuntimeException('Fee and shipping payments must be removed before rolling back their payment types.');
        }

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('type', ['dp', 'tambahan', 'pelunasan'])->change();
        });
    }
};

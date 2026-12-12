<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'registration_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('registration_status', 20)->nullable()->index();
            });
        }

        if (Schema::hasColumn('users', 'role') && Schema::hasColumn('users', 'is_active')) {
            DB::table('users')
                ->where('role', 'division')
                ->whereNull('registration_status')
                ->update(['registration_status' => 'approved']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'registration_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['registration_status']);
                $table->dropColumn('registration_status');
            });
        }
    }
};

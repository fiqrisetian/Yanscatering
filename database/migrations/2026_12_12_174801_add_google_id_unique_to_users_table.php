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
        if (! Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('google_id')->nullable();
                $table->string('google_token')->nullable();
                $table->string('google_refresh_token')->nullable();
            });
        }

        $seenGoogleIds = [];

        foreach (DB::table('users')->whereNotNull('google_id')->orderBy('id')->get(['id', 'google_id']) as $user) {
            $googleId = (string) $user->google_id;

            if (isset($seenGoogleIds[$googleId])) {
                DB::table('users')->where('id', $user->id)->update(['google_id' => null]);

                continue;
            }

            $seenGoogleIds[$googleId] = true;
        }

        if (! Schema::hasIndex('users', 'users_google_id_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('google_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('users', 'users_google_id_unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['google_id']);
            });
        }
    }
};

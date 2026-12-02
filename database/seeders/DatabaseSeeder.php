<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('auth.admin_account.email');
        $password = config('auth.admin_account.password');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD before running the database seeder.');
        }

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($email, $password): void {
                foreach ([
                    'payments',
                    'order_items',
                    'orders',
                    'packages',
                    'menus',
                    'customers',
                    'password_reset_tokens',
                    'sessions',
                    'users',
                ] as $table) {
                    DB::table($table)->delete();
                }

                User::create([
                    'name' => 'Admin Yans Catering',
                    'email' => $email,
                    'password' => $password,
                ]);
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}

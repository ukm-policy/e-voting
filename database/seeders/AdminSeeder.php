<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Seed the initial admin account using local environment configuration.
     */
    public function run(): void
    {
        $username = trim((string) config('evoting.admin_username', ''));
        $password = (string) config('evoting.admin_password', '');

        if ($username === '' || $password === '') {
            if ($this->command !== null) {
                $this->command->warn('AdminSeeder dilewati: set ADMIN_USERNAME dan ADMIN_PASSWORD di file .env lokal, atau jalankan "php artisan admin:create".');
            }

            return;
        }

        if (mb_strlen($username) > 100) {
            if ($this->command !== null) {
                $this->command->error('ADMIN_USERNAME maksimal 100 karakter.');
            }

            return;
        }

        if (mb_strlen($password) < 8) {
            if ($this->command !== null) {
                $this->command->error('ADMIN_PASSWORD minimal 8 karakter.');
            }

            return;
        }

        $admin = User::query()->firstOrCreate(
            ['username' => $username],
            ['password' => $password]
        );

        if ($this->command !== null) {
            if ($admin->wasRecentlyCreated) {
                $this->command->info("Akun admin '{$username}' berhasil dibuat.");
            } else {
                $this->command->info("Akun admin '{$username}' sudah terdaftar; tidak ada perubahan.");
            }
        }
    }
}

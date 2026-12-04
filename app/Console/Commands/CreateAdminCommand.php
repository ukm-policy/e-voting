<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:create {--username= : Username unik untuk akun admin}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat akun admin E-Voting secara interaktif tanpa menyimpan kredensial di kode';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $usernameOption = $this->option('username');
        $username = is_string($usernameOption) && trim($usernameOption) !== ''
            ? trim($usernameOption)
            : trim((string) $this->ask('Masukkan username admin'));

        $password = (string) $this->secret('Masukkan password admin (minimal 8 karakter)');
        $passwordConfirmation = (string) $this->secret('Konfirmasi password admin');

        $validator = Validator::make(
            [
                'username' => $username,
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'username' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
                'password' => ['required', 'string', 'min:8', 'confirmed'],
            ],
            [
                'username.required' => 'Username wajib diisi.',
                'username.min' => 'Username minimal 3 karakter.',
                'username.max' => 'Username maksimal 100 karakter.',
                'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
                'username.unique' => 'Username sudah terdaftar.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::query()->create([
            'username' => $username,
            'password' => $password,
        ]);

        $this->info("Akun admin '{$username}' berhasil dibuat.");

        return self::SUCCESS;
    }
}

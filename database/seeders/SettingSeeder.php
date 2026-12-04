<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Seed the default election settings singleton record.
     */
    public function run(): void
    {
        Setting::query()->firstOrCreate(
            ['id' => Setting::SINGLETON_ID],
            [
                'election_name' => (string) config('evoting.default_election_name', 'Pemilihan Ketua Organisasi'),
                'is_voting_open' => false,
                'ballot_epoch' => 1,
            ]
        );
    }
}

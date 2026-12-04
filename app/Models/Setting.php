<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['id', 'election_name', 'is_voting_open', 'ballot_epoch'])]
class Setting extends Model
{
    /**
     * Singleton primary key identifier.
     */
    public const SINGLETON_ID = 1;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_voting_open' => 'boolean',
            'ballot_epoch' => 'integer',
        ];
    }

    /**
     * Retrieve or initialize the singleton election setting record.
     */
    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => self::SINGLETON_ID],
            [
                'election_name' => (string) config('evoting.default_election_name', 'Pemilihan Ketua Organisasi'),
                'is_voting_open' => false,
                'ballot_epoch' => 1,
            ]
        );
    }
}

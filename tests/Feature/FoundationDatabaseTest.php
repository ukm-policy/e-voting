<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\Vote;
use Database\Seeders\SettingSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_seeder_creates_closed_default_singleton(): void
    {
        $this->seed(SettingSeeder::class);

        $setting = Setting::query()->find(Setting::SINGLETON_ID);

        $this->assertNotNull($setting);
        $this->assertSame('Pemilihan Ketua Organisasi', $setting->election_name);
        $this->assertFalse($setting->is_voting_open);
        $this->assertSame(1, $setting->ballot_epoch);
    }

    public function test_candidate_and_vote_relationships_and_restrict_delete(): void
    {
        $candidate = Candidate::factory()->create(['name' => 'Kandidat Satu']);
        $vote = Vote::factory()->create(['candidate_id' => $candidate->id]);

        $this->assertTrue($vote->candidate->is($candidate));
        $this->assertCount(1, $candidate->votes);
        $this->assertNull(Vote::UPDATED_AT);

        $this->expectException(QueryException::class);
        $candidate->delete();
    }

    public function test_public_home_page_renders_closed_status_without_admin_links(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Pemilihan Ketua Organisasi');
        $response->assertSee('Voting Ditutup');
        $response->assertDontSee('/admin');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VotingKioskTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_kiosk_shows_closed_state_and_hides_candidates_when_voting_closed(): void
    {
        Candidate::factory()->create(['name' => 'Kandidat Tersembunyi']);
        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => false, 'ballot_epoch' => 1]
        );

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Voting Ditutup');
        $response->assertDontSee('Kandidat Tersembunyi');
        $response->assertDontSee('/admin');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_public_kiosk_renders_candidates_in_ascending_id_order_without_vote_counts(): void
    {
        $first = Candidate::factory()->create(['name' => 'Calon Pertama']);
        $second = Candidate::factory()->create(['name' => 'Calon Kedua']);
        Vote::factory()->count(12)->create(['candidate_id' => $first->id]);

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 2]
        );

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Tentukan Pilihanmu');
        $response->assertSeeInOrder(['Calon Pertama', 'Calon Kedua']);
        $response->assertDontSee('12 suara');
        $response->assertDontSee('/admin');
    }

    public function test_valid_vote_submission_persists_vote_and_updates_admin_dashboard(): void
    {
        $admin = User::factory()->create();
        $candidateA = Candidate::factory()->create(['name' => 'Kandidat Alpha']);
        $candidateB = Candidate::factory()->create(['name' => 'Kandidat Beta']);

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        $requestId = Str::uuid()->toString();

        $response = $this->postJson('/vote', [
            'candidate_id' => $candidateA->id,
            'request_id' => $requestId,
            'ballot_epoch' => 1,
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => 'success',
            'message' => 'Voting berhasil! Terima kasih telah menggunakan hak suara Anda.',
        ]);
        $response->assertDontSee('Kandidat Alpha');

        $this->assertDatabaseCount('votes', 1);
        $this->assertDatabaseHas('votes', [
            'candidate_id' => $candidateA->id,
            'request_id' => $requestId,
        ]);

        $dashboard = $this->actingAs($admin)->get('/admin/dashboard');
        $dashboard->assertOk();
        $dashboard->assertSee('100,0%');
        $dashboard->assertSee('0,0%');
    }

    public function test_resubmitting_same_request_id_for_same_candidate_is_idempotent(): void
    {
        $candidate = Candidate::factory()->create();
        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        $requestId = Str::uuid()->toString();

        $this->postJson('/vote', [
            'candidate_id' => $candidate->id,
            'request_id' => $requestId,
            'ballot_epoch' => 1,
        ])->assertOk();

        $this->postJson('/vote', [
            'candidate_id' => $candidate->id,
            'request_id' => $requestId,
            'ballot_epoch' => 1,
        ])->assertOk();

        $this->assertDatabaseCount('votes', 1);
    }

    public function test_resubmitting_same_request_id_for_different_candidate_returns_conflict(): void
    {
        $candidateA = Candidate::factory()->create();
        $candidateB = Candidate::factory()->create();
        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        $requestId = Str::uuid()->toString();

        $this->postJson('/vote', [
            'candidate_id' => $candidateA->id,
            'request_id' => $requestId,
            'ballot_epoch' => 1,
        ])->assertOk();

        $this->postJson('/vote', [
            'candidate_id' => $candidateB->id,
            'request_id' => $requestId,
            'ballot_epoch' => 1,
        ])->assertStatus(409);

        $this->assertDatabaseCount('votes', 1);
        $this->assertSame(0, $candidateB->votes()->count());
    }

    public function test_vote_is_rejected_when_closed_or_epoch_is_stale_or_candidate_missing(): void
    {
        $candidate = Candidate::factory()->create();
        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => false, 'ballot_epoch' => 3]
        );

        $this->postJson('/vote', [
            'candidate_id' => $candidate->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => 3,
        ])->assertStatus(409);

        $this->postJson('/vote', [
            'candidate_id' => $candidate->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => 2,
        ])->assertStatus(409);

        Setting::query()->whereKey(Setting::SINGLETON_ID)->update(['is_voting_open' => true]);

        $this->postJson('/vote', [
            'candidate_id' => 999999,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => 3,
        ])->assertStatus(422);

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_consecutive_voters_receive_distinct_request_ids(): void
    {
        $candidateA = Candidate::factory()->create();
        $candidateB = Candidate::factory()->create();

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        $firstPage = $this->get('/')->assertOk();
        $secondPage = $this->get('/')->assertOk();

        preg_match('/data-request-id="([^"]+)"/', $firstPage->getContent(), $match1);
        preg_match('/data-request-id="([^"]+)"/', $secondPage->getContent(), $match2);

        $this->assertNotEmpty($match1[1] ?? null);
        $this->assertNotEmpty($match2[1] ?? null);
        $this->assertNotSame($match1[1], $match2[1]);

        $this->postJson('/vote', [
            'candidate_id' => $candidateA->id,
            'request_id' => $match1[1],
            'ballot_epoch' => 1,
        ])->assertOk();

        $this->postJson('/vote', [
            'candidate_id' => $candidateB->id,
            'request_id' => $match2[1],
            'ballot_epoch' => 1,
        ])->assertOk();

        $this->assertDatabaseCount('votes', 2);
    }
}

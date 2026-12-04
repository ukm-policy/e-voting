<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use App\Services\VotingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VotingReliabilityAndScaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_and_no_cache_headers_are_present_on_public_and_admin_routes(): void
    {
        $admin = User::factory()->create();
        Setting::current();

        $publicResponse = $this->get('/');
        $publicResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $publicResponse->headers->get('Cache-Control'));
        $publicResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $publicResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $adminResponse = $this->actingAs($admin)->get('/admin/dashboard');
        $adminResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $adminResponse->headers->get('Cache-Control'));
        $adminResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $adminResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_stale_epoch_cannot_be_reused_across_close_reopen_and_reset_cycles(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create([
            'password' => Hash::make('admin-pass-123'),
        ]);

        $photo1 = UploadedFile::fake()->image('c1.jpg')->store('candidates', 'public');
        $photo2 = UploadedFile::fake()->image('c2.jpg')->store('candidates', 'public');
        $c1 = Candidate::factory()->create(['photo' => $photo1]);
        $c2 = Candidate::factory()->create(['photo' => $photo2]);

        Setting::current();

        // Open voting (epoch 1 -> 2)
        $this->actingAs($admin)->patch('/admin/voting/status', ['is_voting_open' => 1])->assertRedirect();
        $epochOpen1 = Setting::current()->ballot_epoch;

        $this->postJson('/vote', [
            'candidate_id' => $c1->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => $epochOpen1,
        ])->assertOk();

        // Close voting (epoch 2 -> 3)
        $this->actingAs($admin)->patch('/admin/voting/status', ['is_voting_open' => 0])->assertRedirect();

        // Old form with epochOpen1 must be rejected
        $this->postJson('/vote', [
            'candidate_id' => $c2->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => $epochOpen1,
        ])->assertStatus(409);

        // Reopen voting (epoch 3 -> 4), previous vote remains
        $this->actingAs($admin)->patch('/admin/voting/status', ['is_voting_open' => 1])->assertRedirect();
        $epochOpen2 = Setting::current()->ballot_epoch;
        $this->assertGreaterThan($epochOpen1, $epochOpen2);
        $this->assertDatabaseCount('votes', 1);

        // Old epoch still rejected, new epoch accepted
        $this->postJson('/vote', [
            'candidate_id' => $c2->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => $epochOpen1,
        ])->assertStatus(409);

        $this->postJson('/vote', [
            'candidate_id' => $c2->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => $epochOpen2,
        ])->assertOk();

        $this->assertDatabaseCount('votes', 2);

        // Close and reset
        $this->actingAs($admin)->patch('/admin/voting/status', ['is_voting_open' => 0])->assertRedirect();
        $this->actingAs($admin)->post('/admin/votes/reset', [
            'password' => 'admin-pass-123',
            'confirm_reset' => '1',
        ])->assertRedirect();

        $this->assertDatabaseCount('votes', 0);

        // Reopen new session (new epoch)
        $this->actingAs($admin)->patch('/admin/voting/status', ['is_voting_open' => 1])->assertRedirect();
        $epochAfterReset = Setting::current()->ballot_epoch;

        $this->postJson('/vote', [
            'candidate_id' => $c1->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => $epochOpen2,
        ])->assertStatus(409);

        $this->postJson('/vote', [
            'candidate_id' => $c1->id,
            'request_id' => Str::uuid()->toString(),
            'ballot_epoch' => $epochAfterReset,
        ])->assertOk();

        $this->assertDatabaseCount('votes', 1);
    }

    public function test_reset_votes_rate_limiter_blocks_excessive_wrong_password_attempts(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('admin-pass-123'),
        ]);
        Setting::current();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($admin)->post('/admin/votes/reset', [
                'password' => 'wrong-pass',
                'confirm_reset' => '1',
            ])->assertSessionHasErrors('password');
        }

        $this->actingAs($admin)->post('/admin/votes/reset', [
            'password' => 'wrong-pass',
            'confirm_reset' => '1',
        ])->assertStatus(429);
    }

    public function test_500_synthetic_votes_maintain_exact_counts_and_fast_dashboard_response(): void
    {
        $admin = User::factory()->create();
        $c1 = Candidate::factory()->create(['name' => 'Kandidat Satu']);
        $c2 = Candidate::factory()->create(['name' => 'Kandidat Dua']);
        $c3 = Candidate::factory()->create(['name' => 'Kandidat Tiga']);

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        /** @var VotingService $service */
        $service = app(VotingService::class);

        $startCast = microtime(true);
        for ($i = 0; $i < 250; $i++) {
            $service->castVote($c1->id, Str::uuid()->toString(), 1);
        }
        for ($i = 0; $i < 150; $i++) {
            $service->castVote($c2->id, Str::uuid()->toString(), 1);
        }
        for ($i = 0; $i < 100; $i++) {
            $service->castVote($c3->id, Str::uuid()->toString(), 1);
        }
        $castDuration = microtime(true) - $startCast;

        $this->assertSame(500, Vote::query()->count());
        $this->assertSame(250, $c1->votes()->count());
        $this->assertSame(150, $c2->votes()->count());
        $this->assertSame(100, $c3->votes()->count());

        $startDashboard = microtime(true);
        $dashboard = $this->actingAs($admin)->get('/admin/dashboard');
        $dashboardDuration = microtime(true) - $startDashboard;

        $dashboard->assertOk();
        $dashboard->assertSee('500');
        $dashboard->assertSee('50,0%');
        $dashboard->assertSee('30,0%');
        $dashboard->assertSee('20,0%');

        $this->assertLessThan(1.0, $dashboardDuration);
        $this->assertGreaterThan(0.0, $castDuration);
    }
}

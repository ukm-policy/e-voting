<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardAndVotingControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_change_voting_status_or_reset_votes(): void
    {
        $this->patch('/admin/voting/status', ['is_voting_open' => 1])
            ->assertRedirect(route('admin.login'));

        $this->post('/admin/votes/reset', ['password' => 'anything', 'confirm_reset' => '1'])
            ->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_handles_zero_votes_and_calculates_exact_percentages(): void
    {
        $admin = User::factory()->create();
        Setting::current();

        $candidateA = Candidate::factory()->create(['name' => 'Kandidat Alpha']);
        $candidateB = Candidate::factory()->create(['name' => 'Kandidat Beta']);

        $zeroResponse = $this->actingAs($admin)->get('/admin/dashboard');
        $zeroResponse->assertOk();
        $zeroResponse->assertSee('0,0%');

        Vote::factory()->count(75)->create(['candidate_id' => $candidateA->id]);
        Vote::factory()->count(45)->create(['candidate_id' => $candidateB->id]);

        $statsResponse = $this->actingAs($admin)->get('/admin/dashboard');
        $statsResponse->assertOk();
        $statsResponse->assertSee('120');
        $statsResponse->assertSee('62,5%');
        $statsResponse->assertSee('37,5%');
    }

    public function test_cannot_open_voting_with_fewer_than_two_candidates(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $setting = Setting::current();

        $this->actingAs($admin)->patch('/admin/voting/status', [
            'is_voting_open' => 1,
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertFalse($setting->fresh()->is_voting_open);

        $photo = UploadedFile::fake()->image('k1.jpg')->store('candidates', 'public');
        Candidate::factory()->create(['photo' => $photo]);

        $this->actingAs($admin)->patch('/admin/voting/status', [
            'is_voting_open' => 1,
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertFalse($setting->fresh()->is_voting_open);
    }

    public function test_can_open_and_close_voting_with_at_least_two_candidates_and_valid_photos(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $setting = Setting::current();
        $initialEpoch = $setting->ballot_epoch;

        $photo1 = UploadedFile::fake()->image('k1.jpg')->store('candidates', 'public');
        $photo2 = UploadedFile::fake()->image('k2.jpg')->store('candidates', 'public');
        Candidate::factory()->create(['photo' => $photo1]);
        Candidate::factory()->create(['photo' => $photo2]);

        $this->actingAs($admin)->patch('/admin/voting/status', [
            'is_voting_open' => 1,
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $setting->refresh();
        $this->assertTrue($setting->is_voting_open);
        $this->assertSame($initialEpoch + 1, $setting->ballot_epoch);

        $this->actingAs($admin)->patch('/admin/voting/status', [
            'is_voting_open' => 0,
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $setting->refresh();
        $this->assertFalse($setting->is_voting_open);
        $this->assertSame($initialEpoch + 2, $setting->ballot_epoch);
    }

    public function test_reset_votes_is_rejected_when_voting_is_open_or_password_is_wrong(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('admin-secret-123'),
        ]);
        $candidate = Candidate::factory()->create();
        Vote::factory()->count(5)->create(['candidate_id' => $candidate->id]);

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        $this->actingAs($admin)->post('/admin/votes/reset', [
            'password' => 'admin-secret-123',
            'confirm_reset' => '1',
        ])->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('votes', 5);

        Setting::query()->whereKey(Setting::SINGLETON_ID)->update(['is_voting_open' => false]);

        $this->actingAs($admin)->from('/admin/dashboard')->post('/admin/votes/reset', [
            'password' => 'wrong-password',
            'confirm_reset' => '1',
        ])->assertRedirect('/admin/dashboard')
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('votes', 5);
    }

    public function test_reset_votes_succeeds_when_closed_with_valid_password_and_confirmation(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('admin-secret-123'),
        ]);
        $candidateA = Candidate::factory()->create();
        $candidateB = Candidate::factory()->create();
        Vote::factory()->count(4)->create(['candidate_id' => $candidateA->id]);
        Vote::factory()->count(6)->create(['candidate_id' => $candidateB->id]);

        $setting = Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => false, 'ballot_epoch' => 3]
        );

        $response = $this->actingAs($admin)->post('/admin/votes/reset', [
            'password' => 'admin-secret-123',
            'confirm_reset' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('success');

        $this->assertDatabaseCount('votes', 0);
        $this->assertDatabaseCount('candidates', 2);

        $setting->refresh();
        $this->assertFalse($setting->is_voting_open);
        $this->assertSame(4, $setting->ballot_epoch);
    }
}

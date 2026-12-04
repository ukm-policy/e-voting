<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCandidateTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_candidate_routes_or_mutate_candidates(): void
    {
        $candidate = Candidate::factory()->create();

        $this->get('/admin/candidates')->assertRedirect(route('admin.login'));
        $this->get('/admin/candidates/create')->assertRedirect(route('admin.login'));
        $this->post('/admin/candidates', ['name' => 'Test'])->assertRedirect(route('admin.login'));
        $this->get("/admin/candidates/{$candidate->id}/edit")->assertRedirect(route('admin.login'));
        $this->put("/admin/candidates/{$candidate->id}", ['name' => 'Updated'])->assertRedirect(route('admin.login'));
        $this->delete("/admin/candidates/{$candidate->id}")->assertRedirect(route('admin.login'));

        $this->assertDatabaseCount('candidates', 1);
    }

    public function test_admin_can_create_update_and_delete_candidate_with_valid_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $setting = Setting::current();
        $initialEpoch = $setting->ballot_epoch;

        $photo = UploadedFile::fake()->image('kandidat1.jpg', 400, 500)->size(500);

        $createResponse = $this->actingAs($admin)->post('/admin/candidates', [
            'name' => '  Budi Santoso  ',
            'photo' => $photo,
        ]);

        $createResponse->assertRedirect(route('admin.candidates.index'));
        $candidate = Candidate::query()->first();
        $this->assertNotNull($candidate);
        $this->assertSame('Budi Santoso', $candidate->name);
        Storage::disk('public')->assertExists($candidate->photo);

        $oldPhoto = $candidate->photo;
        $newPhoto = UploadedFile::fake()->image('kandidat1-baru.png', 400, 500)->size(600);

        $updateResponse = $this->actingAs($admin)->put("/admin/candidates/{$candidate->id}", [
            'name' => 'Budi Santoso Updated',
            'photo' => $newPhoto,
        ]);

        $updateResponse->assertRedirect(route('admin.candidates.index'));
        $candidate->refresh();
        $this->assertSame('Budi Santoso Updated', $candidate->name);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($candidate->photo);

        $deleteResponse = $this->actingAs($admin)->delete("/admin/candidates/{$candidate->id}");
        $deleteResponse->assertRedirect(route('admin.candidates.index'));

        $this->assertDatabaseCount('candidates', 0);
        Storage::disk('public')->assertMissing($candidate->photo);

        $setting->refresh();
        $this->assertSame($initialEpoch + 3, $setting->ballot_epoch);
    }

    public function test_candidate_validation_rejects_invalid_or_oversized_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($admin)->post('/admin/candidates', [
            'name' => 'Kandidat Invalid',
            'photo' => $invalidFile,
        ])->assertSessionHasErrors('photo');

        $oversizedPhoto = UploadedFile::fake()->image('huge.jpg')->size(2500);
        $this->actingAs($admin)->post('/admin/candidates', [
            'name' => 'Kandidat Terlalu Besar',
            'photo' => $oversizedPhoto,
        ])->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('candidates', 0);
    }

    public function test_candidate_mutations_are_rejected_when_voting_is_open(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $candidate = Candidate::factory()->create(['name' => 'Kandidat Tetap']);

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => true, 'ballot_epoch' => 1]
        );

        $this->actingAs($admin)->post('/admin/candidates', [
            'name' => 'Kandidat Baru',
            'photo' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->put("/admin/candidates/{$candidate->id}", [
            'name' => 'Diubah',
        ])->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->delete("/admin/candidates/{$candidate->id}")
            ->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('candidates', 1);
        $this->assertSame('Kandidat Tetap', $candidate->fresh()->name);
    }

    public function test_candidate_mutations_are_rejected_when_votes_already_exist_even_if_closed(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $candidate = Candidate::factory()->create(['name' => 'Kandidat Terkunci']);
        Vote::factory()->create(['candidate_id' => $candidate->id]);

        Setting::query()->updateOrCreate(
            ['id' => Setting::SINGLETON_ID],
            ['election_name' => 'Pemilihan Ketua Organisasi', 'is_voting_open' => false, 'ballot_epoch' => 2]
        );

        $this->actingAs($admin)->post('/admin/candidates', [
            'name' => 'Kandidat Baru',
            'photo' => UploadedFile::fake()->image('baru.jpg'),
        ])->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->put("/admin/candidates/{$candidate->id}", [
            'name' => 'Diubah',
        ])->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin)->delete("/admin/candidates/{$candidate->id}")
            ->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('candidates', 1);
        $this->assertSame('Kandidat Terkunci', $candidate->fresh()->name);
    }
}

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

class CandidateVisionMissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_clear_profile(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/admin/candidates', [
            'name' => 'Calon A', 'photo' => UploadedFile::fake()->image('a.jpg'),
            'vision' => 'Visi awal', 'mission' => "Satu\nDua",
        ])->assertRedirect(route('admin.candidates.index'))->assertSessionHasNoErrors();
        $candidate = Candidate::query()->firstOrFail();
        $this->assertSame('Visi awal', $candidate->vision);
        $this->assertSame("Satu\nDua", $candidate->mission);
        $this->get("/admin/candidates/{$candidate->id}/edit")->assertSee('Visi awal');
        $this->put("/admin/candidates/{$candidate->id}", [
            'name' => 'Calon A', 'vision' => 'Visi baru', 'mission' => '',
        ])->assertRedirect(route('admin.candidates.index'))->assertSessionHasNoErrors();
        $this->assertSame('Visi baru', $candidate->fresh()->vision);
        $this->assertNull($candidate->fresh()->mission);
        $this->put("/admin/candidates/{$candidate->id}", ['name' => 'Calon A'])->assertSessionHasNoErrors();
        $this->assertSame('Visi baru', $candidate->fresh()->vision);
    }

    public function test_profile_validation_limits_and_types(): void
    {
        $candidate = Candidate::factory()->create();
        $this->actingAs(User::factory()->create())->put("/admin/candidates/{$candidate->id}", [
            'name' => 'Calon A', 'vision' => str_repeat('a', 2001), 'mission' => str_repeat('b', 5001),
        ])->assertSessionHasErrors(['vision', 'mission']);
        $this->put("/admin/candidates/{$candidate->id}", [
            'name' => 'Calon A', 'vision' => ['invalid'], 'mission' => ['invalid'],
        ])->assertSessionHasErrors(['vision', 'mission']);
    }

    public function test_public_profile_is_escaped_and_optional(): void
    {
        $candidate = Candidate::factory()->create(['vision' => '<script>alert(1)</script>', 'mission' => "Poin satu\nPoin dua"]);
        $legacy = Candidate::factory()->create();
        Setting::current()->update(['is_voting_open' => true]);
        $response = $this->get('/')->assertOk()->assertSee('Lihat Visi &amp; Misi', false)
            ->assertSee('profile-'.$candidate->id)->assertDontSee('profile-'.$legacy->id)
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee("Poin satu\nPoin dua")->assertDontSee('/admin');
        $this->assertDatabaseCount('votes', 0);
        Setting::current()->update(['is_voting_open' => false]);
        $this->get('/')->assertDontSee('Poin satu');
    }

    public function test_profile_changes_respect_roster_lock(): void
    {
        $candidate = Candidate::factory()->create(['vision' => 'Tetap']);
        $this->actingAs(User::factory()->create());
        $setting = Setting::current();
        $setting->update(['is_voting_open' => true]);
        $this->put("/admin/candidates/{$candidate->id}", ['name' => $candidate->name, 'vision' => 'Diubah'])->assertSessionHas('error');
        $setting->update(['is_voting_open' => false]);
        Vote::factory()->create(['candidate_id' => $candidate->id]);
        $this->put("/admin/candidates/{$candidate->id}", ['name' => $candidate->name, 'vision' => 'Diubah lagi'])->assertSessionHas('error');
        $this->assertSame('Tetap', $candidate->fresh()->vision);
    }
}

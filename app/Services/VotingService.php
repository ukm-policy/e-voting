<?php

namespace App\Services;

use App\Exceptions\VotingRuleException;
use App\Models\Candidate;
use App\Models\Setting;
use App\Models\Vote;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class VotingService
{
    /**
     * Get dashboard statistics and candidate vote breakdown.
     *
     * @return array{
     *     setting: Setting,
     *     total_votes: int,
     *     total_candidates: int,
     *     is_roster_locked: bool,
     *     candidates: array<int, array{id: int, name: string, photo: string, votes: int, percentage: float}>
     * }
     */
    public function getDashboardStats(): array
    {
        $setting = Setting::current();
        $totalVotes = Vote::query()->count();

        $candidates = Candidate::query()
            ->withCount('votes')
            ->orderBy('id')
            ->get()
            ->map(function (Candidate $candidate) use ($totalVotes): array {
                $votesCount = (int) $candidate->votes_count;
                $percentage = $totalVotes > 0
                    ? round(($votesCount / $totalVotes) * 100, 1)
                    : 0.0;

                return [
                    'id' => $candidate->id,
                    'name' => $candidate->name,
                    'photo' => $candidate->photo,
                    'votes' => $votesCount,
                    'percentage' => $percentage,
                ];
            })
            ->all();

        return [
            'setting' => $setting,
            'total_votes' => $totalVotes,
            'total_candidates' => count($candidates),
            'is_roster_locked' => $setting->is_voting_open || $totalVotes > 0,
            'candidates' => $candidates,
        ];
    }

    /**
     * Cast a vote atomically with ballot_epoch validation and request_id idempotency.
     *
     * @throws VotingRuleException
     */
    public function castVote(int $candidateId, string $requestId, int $ballotEpoch): Vote
    {
        try {
            return DB::transaction(function () use ($candidateId, $requestId, $ballotEpoch): Vote {
                $setting = $this->lockSetting();

                if ((int) $setting->ballot_epoch !== $ballotEpoch) {
                    throw new VotingRuleException(
                        'Sesi pemungutan suara telah diperbarui atau ditutup. Silakan muat ulang halaman.',
                        409
                    );
                }

                $existingVote = Vote::query()->where('request_id', $requestId)->first();
                if ($existingVote !== null) {
                    if ((int) $existingVote->candidate_id === $candidateId) {
                        return $existingVote;
                    }

                    throw new VotingRuleException(
                        'Permintaan suara tidak valid karena ID permintaan sudah digunakan untuk kandidat berbeda.',
                        409
                    );
                }

                if (! $setting->is_voting_open) {
                    throw new VotingRuleException(
                        'Voting sudah ditutup. Suara baru tidak dapat diterima.',
                        409
                    );
                }

                if (! Candidate::query()->whereKey($candidateId)->exists()) {
                    throw new VotingRuleException(
                        'Kandidat yang dipilih tidak ditemukan.',
                        422
                    );
                }

                return Vote::query()->create([
                    'candidate_id' => $candidateId,
                    'request_id' => $requestId,
                ]);
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                $existingVote = Vote::query()->where('request_id', $requestId)->first();
                if ($existingVote !== null && (int) $existingVote->candidate_id === $candidateId) {
                    return $existingVote;
                }

                throw new VotingRuleException(
                    'Permintaan suara mengalami konflik. Silakan periksa status pemungutan suara.',
                    409,
                    $e
                );
            }

            throw $e;
        }
    }

    /**
     * Determine whether candidate roster mutations are currently locked.
     */
    public function isRosterLocked(): bool
    {
        $setting = Setting::current();

        return $setting->is_voting_open || Vote::query()->exists();
    }

    /**
     * Create a new candidate with an uploaded photo inside a locked transaction.
     *
     * @throws VotingRuleException
     */
    public function createCandidate(string $name, UploadedFile $photo, array $profile = []): Candidate
    {
        $newPhotoPath = $this->storePhoto($photo);

        try {
            return DB::transaction(function () use ($name, $newPhotoPath, $profile): Candidate {
                $setting = $this->lockSetting();
                $this->ensureRosterUnlocked($setting);

                $candidate = Candidate::query()->create([
                    'name' => trim($name),
                    'photo' => $newPhotoPath,
                    ...array_intersect_key($profile, array_flip(['vision', 'mission'])),
                ]);

                $setting->increment('ballot_epoch');

                return $candidate;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPhotoPath);

            throw $e;
        }
    }

    /**
     * Update an existing candidate and safely replace its photo if provided.
     *
     * @throws VotingRuleException
     */
    public function updateCandidate(Candidate $candidate, string $name, ?UploadedFile $photo = null, array $profile = []): Candidate
    {
        $newPhotoPath = $photo !== null ? $this->storePhoto($photo) : null;
        $oldPhotoPath = $candidate->photo;

        try {
            $updatedCandidate = DB::transaction(function () use ($candidate, $name, $newPhotoPath, $profile): Candidate {
                $setting = $this->lockSetting();
                $this->ensureRosterUnlocked($setting);

                $lockedCandidate = Candidate::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();

                $attributes = ['name' => trim($name), ...array_intersect_key($profile, array_flip(['vision', 'mission']))];
                if ($newPhotoPath !== null) {
                    $attributes['photo'] = $newPhotoPath;
                }

                $lockedCandidate->update($attributes);
                $setting->increment('ballot_epoch');

                return $lockedCandidate;
            });

            if ($newPhotoPath !== null && $oldPhotoPath !== '' && $oldPhotoPath !== $newPhotoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }

            return $updatedCandidate;
        } catch (Throwable $e) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }

            throw $e;
        }
    }

    /**
     * Delete a candidate when the roster is unlocked and remove its stored photo after commit.
     *
     * @throws VotingRuleException
     */
    public function deleteCandidate(Candidate $candidate): void
    {
        $oldPhotoPath = $candidate->photo;

        DB::transaction(function () use ($candidate): void {
            $setting = $this->lockSetting();
            $this->ensureRosterUnlocked($setting);

            $lockedCandidate = Candidate::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();
            $lockedCandidate->delete();

            $setting->increment('ballot_epoch');
        });

        if ($oldPhotoPath !== '') {
            Storage::disk('public')->delete($oldPhotoPath);
        }
    }

    /**
     * Open or close voting atomically while enforcing minimum candidate requirements.
     *
     * @throws VotingRuleException
     */
    public function setVotingStatus(bool $open): Setting
    {
        return DB::transaction(function () use ($open): Setting {
            $setting = $this->lockSetting();

            if ($open) {
                $candidates = Candidate::query()->get(['id', 'photo']);

                if ($candidates->count() < 2) {
                    throw new VotingRuleException('Voting hanya dapat dibuka jika tersedia minimal 2 kandidat.');
                }

                foreach ($candidates as $candidate) {
                    if ($candidate->photo === '' || ! Storage::disk('public')->exists($candidate->photo)) {
                        throw new VotingRuleException('Semua kandidat harus memiliki file foto yang valid sebelum voting dibuka.');
                    }
                }
            }

            if ($setting->is_voting_open !== $open) {
                $setting->is_voting_open = $open;
                $setting->ballot_epoch = $setting->ballot_epoch + 1;
                $setting->save();
            }

            return $setting;
        });
    }

    /**
     * Reset all votes atomically while voting is closed without deleting candidates.
     *
     * @throws VotingRuleException
     */
    public function resetVotes(): Setting
    {
        return DB::transaction(function (): Setting {
            $setting = $this->lockSetting();

            if ($setting->is_voting_open) {
                throw new VotingRuleException('Reset suara hanya dapat dilakukan saat voting ditutup.');
            }

            Vote::query()->delete();

            $setting->ballot_epoch = $setting->ballot_epoch + 1;
            $setting->save();

            return $setting;
        });
    }

    /**
     * Lock and return the singleton settings row inside an active transaction.
     */
    private function lockSetting(): Setting
    {
        Setting::current();

        return Setting::query()
            ->whereKey(Setting::SINGLETON_ID)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Ensure voting is closed and no votes exist before mutating candidates.
     *
     * @throws VotingRuleException
     */
    private function ensureRosterUnlocked(Setting $setting): void
    {
        if ($setting->is_voting_open) {
            throw new VotingRuleException('Perubahan kandidat ditolak karena voting sedang dibuka.');
        }

        if (Vote::query()->exists()) {
            throw new VotingRuleException('Perubahan kandidat ditolak karena sudah terdapat suara masuk. Reset suara terlebih dahulu jika ingin mengubah kandidat.');
        }
    }

    /**
     * Store an uploaded candidate photo with a random filename on the public disk.
     */
    private function storePhoto(UploadedFile $photo): string
    {
        $extension = strtolower($photo->getClientOriginalExtension() ?: $photo->extension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;

        return (string) $photo->storeAs('candidates', $filename, 'public');
    }

    /**
     * Check whether a QueryException was caused by a unique constraint violation.
     */
    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        return $sqlState === '23000' || $driverCode === 1062 || $driverCode === 19;
    }
}

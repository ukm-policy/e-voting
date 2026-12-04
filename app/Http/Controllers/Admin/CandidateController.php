<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCandidateRequest;
use App\Http\Requests\Admin\UpdateCandidateRequest;
use App\Models\Candidate;
use App\Models\Setting;
use App\Models\Vote;
use App\Services\VotingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CandidateController extends Controller
{
    public function __construct(private readonly VotingService $votingService)
    {
    }

    /**
     * Display the candidate management list.
     */
    public function index(): View
    {
        $setting = Setting::current();
        $totalVotes = Vote::query()->count();
        $candidates = Candidate::query()->orderBy('id')->get();

        return view('admin.candidates.index', [
            'setting' => $setting,
            'total_votes' => $totalVotes,
            'is_roster_locked' => $setting->is_voting_open || $totalVotes > 0,
            'candidates' => $candidates,
        ]);
    }

    /**
     * Show the form for creating a new candidate.
     */
    public function create(): View|RedirectResponse
    {
        if ($this->votingService->isRosterLocked()) {
            return redirect()
                ->route('admin.candidates.index')
                ->with('error', 'Penambahan kandidat tidak diizinkan saat voting dibuka atau sudah ada suara masuk.');
        }

        return view('admin.candidates.create');
    }

    /**
     * Store a newly created candidate in storage.
     */
    public function store(StoreCandidateRequest $request): RedirectResponse
    {
        try {
            $this->votingService->createCandidate(
                (string) $request->validated('name'),
                $request->file('photo'),
                $request->safe()->only(['vision', 'mission'])
            );
        } catch (VotingRuleException $e) {
            return redirect()
                ->route('admin.candidates.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.candidates.index')
            ->with('success', 'Kandidat berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified candidate.
     */
    public function edit(Candidate $candidate): View|RedirectResponse
    {
        if ($this->votingService->isRosterLocked()) {
            return redirect()
                ->route('admin.candidates.index')
                ->with('error', 'Perubahan kandidat tidak diizinkan saat voting dibuka atau sudah ada suara masuk.');
        }

        return view('admin.candidates.edit', [
            'candidate' => $candidate,
        ]);
    }

    /**
     * Update the specified candidate in storage.
     */
    public function update(UpdateCandidateRequest $request, Candidate $candidate): RedirectResponse
    {
        try {
            $this->votingService->updateCandidate(
                $candidate,
                (string) $request->validated('name'),
                $request->file('photo'),
                $request->safe()->only(['vision', 'mission'])
            );
        } catch (VotingRuleException $e) {
            return redirect()
                ->route('admin.candidates.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.candidates.index')
            ->with('success', 'Data kandidat berhasil diperbarui.');
    }

    /**
     * Remove the specified candidate from storage.
     */
    public function destroy(Candidate $candidate): RedirectResponse
    {
        try {
            $this->votingService->deleteCandidate($candidate);
        } catch (VotingRuleException $e) {
            return redirect()
                ->route('admin.candidates.index')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.candidates.index')
            ->with('success', 'Kandidat berhasil dihapus.');
    }
}

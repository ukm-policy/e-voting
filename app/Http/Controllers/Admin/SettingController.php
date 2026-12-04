<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\VotingRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetVotesRequest;
use App\Http\Requests\Admin\UpdateVotingStatusRequest;
use App\Services\VotingService;
use Illuminate\Http\RedirectResponse;

class SettingController extends Controller
{
    public function __construct(private readonly VotingService $votingService)
    {
    }

    /**
     * Open or close the voting session.
     */
    public function updateStatus(UpdateVotingStatusRequest $request): RedirectResponse
    {
        $open = (bool) $request->validated('is_voting_open');

        try {
            $setting = $this->votingService->setVotingStatus($open);
        } catch (VotingRuleException $e) {
            return redirect()
                ->route('admin.dashboard')
                ->with('error', $e->getMessage());
        }

        $message = $setting->is_voting_open
            ? 'Voting berhasil dibuka.'
            : 'Voting berhasil ditutup.';

        return redirect()
            ->route('admin.dashboard')
            ->with('success', $message);
    }

    /**
     * Reset all votes after verifying admin password and explicit confirmation.
     */
    public function resetVotes(ResetVotesRequest $request): RedirectResponse
    {
        try {
            $this->votingService->resetVotes();
        } catch (VotingRuleException $e) {
            return redirect()
                ->route('admin.dashboard')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Seluruh suara berhasil direset. Kandidat tetap tersimpan dan voting dalam status ditutup.');
    }
}

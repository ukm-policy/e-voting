<?php

namespace App\Http\Controllers;

use App\Exceptions\VotingRuleException;
use App\Http\Requests\CastVoteRequest;
use App\Models\Candidate;
use App\Models\Setting;
use App\Services\VotingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class VoteController extends Controller
{
    public function __construct(private readonly VotingService $votingService)
    {
    }

    /**
     * Display the public voting kiosk page without voter login or vote counts.
     */
    public function index(): View
    {
        $setting = Setting::current();
        $candidates = $setting->is_voting_open
            ? Candidate::query()->orderBy('id')->get(['id', 'name', 'photo', 'vision', 'mission'])
            : collect();

        return view('voting.index', [
            'setting' => $setting,
            'candidates' => $candidates,
            'request_id' => Str::uuid()->toString(),
        ]);
    }

    /**
     * Persist a voter's ballot atomically and return a response without any vote results.
     */
    public function store(CastVoteRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $this->votingService->castVote(
                (int) $request->validated('candidate_id'),
                (string) $request->validated('request_id'),
                (int) $request->validated('ballot_epoch')
            );
        } catch (VotingRuleException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], $e->statusCode);
            }

            return redirect()
                ->route('voting.index')
                ->with('error', $e->getMessage());
        }

        $successMessage = 'Voting berhasil! Terima kasih telah menggunakan hak suara Anda.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $successMessage,
            ]);
        }

        return redirect()
            ->route('voting.index')
            ->with('vote_success', $successMessage);
    }
}

@extends('layouts.app')

@section('title', $setting->election_name . ' — ' . config('app.name', 'E-Voting Kiosk'))

@section('content')
    <header class="border-b border-[#27272A] bg-[#18181B]">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
            <h1 class="text-base font-semibold tracking-tight text-[#FAFAFA] sm:text-lg">
                {{ $setting->election_name }}
            </h1>
            @if ($setting->is_voting_open)
                <span class="inline-flex items-center gap-2 rounded-xl border border-[#22C55E]/30 bg-[#22C55E]/10 px-3 py-1 text-xs font-medium text-[#22C55E]">
                    <span class="h-2 w-2 rounded-full bg-[#22C55E]"></span>
                    Voting Dibuka
                </span>
            @else
                <span class="inline-flex items-center gap-2 rounded-xl border border-[#27272A] bg-[#09090B] px-3 py-1 text-xs font-medium text-[#A1A1AA]">
                    <span class="h-2 w-2 rounded-full bg-[#A1A1AA]"></span>
                    Voting Ditutup
                </span>
            @endif
        </div>
    </header>

    <main class="flex flex-1 flex-col justify-center px-4 py-8 sm:px-6 sm:py-10">
        @if (! $setting->is_voting_open)
            <div class="mx-auto w-full max-w-lg rounded-2xl border border-[#27272A] bg-[#18181B] p-8 text-center">
                <div class="mx-auto mb-4 inline-flex h-12 w-12 items-center justify-center rounded-2xl border border-[#27272A] bg-[#09090B] text-[#A1A1AA]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <h2 class="text-xl font-semibold tracking-tight text-[#FAFAFA]">Voting Ditutup</h2>
                <p class="mt-2 text-sm text-[#A1A1AA]">
                    Pemungutan suara saat ini sedang ditutup. Silakan tunggu petugas membuka sesi pemilihan.
                </p>
            </div>
        @elseif ($candidates->isEmpty())
            <div class="mx-auto w-full max-w-lg rounded-2xl border border-dashed border-[#27272A] bg-[#18181B] p-8 text-center">
                <h2 class="text-xl font-semibold tracking-tight text-[#FAFAFA]">Belum Ada Kandidat</h2>
                <p class="mt-2 text-sm text-[#A1A1AA]">
                    Daftar kandidat belum tersedia. Silakan hubungi petugas pemilihan.
                </p>
            </div>
        @else
            <div id="votingKiosk"
                 data-vote-url="{{ route('voting.store') }}"
                 data-home-url="{{ route('voting.index') }}"
                 data-request-id="{{ $request_id }}"
                 data-ballot-epoch="{{ $setting->ballot_epoch }}"
                 class="mx-auto w-full {{ $candidates->count() === 2 ? 'max-w-4xl' : 'max-w-6xl' }}">
                <div id="votingBoard">
                    <div class="mb-8 text-center">
                        <h2 class="text-2xl font-semibold tracking-tight text-[#FAFAFA] sm:text-3xl">
                            Tentukan Pilihanmu
                        </h2>
                        <p class="mt-2 text-sm text-[#A1A1AA]">
                            Klik salah satu kartu kandidat di bawah ini untuk memilih dan mengonfirmasi suara Anda.
                        </p>
                    </div>

                    @if (session('error'))
                        <div role="alert" class="mx-auto mb-6 max-w-2xl rounded-xl border border-[#EF4444]/40 bg-[#EF4444]/10 px-4 py-3 text-center text-sm text-[#EF4444]">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div class="grid gap-6 {{ $candidates->count() === 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3' }}">
                        @foreach ($candidates as $candidate)
                            <article class="flex flex-col rounded-2xl border border-[#27272A] bg-[#18181B] p-2">
                            <button type="button"
                                    data-candidate-card
                                    data-candidate-id="{{ $candidate->id }}"
                                    data-candidate-name="{{ $candidate->name }}"
                                    data-candidate-photo="{{ asset('storage/' . $candidate->photo) }}"
                                    class="group flex flex-1 w-full flex-col overflow-hidden rounded-2xl border border-[#27272A] bg-[#18181B] text-left transition-all duration-150 hover:border-[#6366F1] hover:bg-[#18181B]/90 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8] focus-visible:ring-offset-2 focus-visible:ring-offset-[#09090B]">
                                <div class="aspect-[4/5] w-full overflow-hidden bg-[#09090B]">
                                    <img src="{{ asset('storage/' . $candidate->photo) }}"
                                         alt="{{ $candidate->name }}"
                                         class="h-full w-full object-cover transition-transform duration-200 group-hover:scale-[1.02]">
                                </div>
                                <div class="flex flex-1 flex-col justify-between gap-3 p-5">
                                    <h3 class="text-lg font-semibold tracking-tight text-[#FAFAFA]">
                                        {{ $candidate->name }}
                                    </h3>
                                    <span class="inline-flex w-full items-center justify-center rounded-xl bg-[#6366F1] px-4 py-2.5 text-sm font-semibold text-white transition-colors group-hover:bg-[#818CF8]">
                                        Pilih Kandidat
                                    </span>
                                </div>
                            </button>
                            <div class="min-h-14 p-2">
                                @if (filled($candidate->vision) || filled($candidate->mission))
                                    <button type="button" data-profile-open="profile-{{ $candidate->id }}" aria-haspopup="dialog"
                                            class="w-full rounded-xl border border-[#3F3F46] px-4 py-2.5 text-sm font-medium text-[#FAFAFA] hover:border-[#818CF8] focus-visible:ring-2 focus-visible:ring-[#818CF8]">
                                        Lihat Visi &amp; Misi
                                    </button>
                                    <dialog id="profile-{{ $candidate->id }}" data-profile-dialog aria-labelledby="profile-title-{{ $candidate->id }}"
                                            class="fixed inset-0 m-auto max-h-[85vh] w-[calc(100%-2rem)] max-w-2xl overflow-y-auto rounded-2xl border border-[#3F3F46] bg-[#18181B] p-6 text-[#FAFAFA] shadow-2xl backdrop:bg-black/80">
                                        <div class="mb-5 flex items-center gap-4">
                                            <img src="{{ asset('storage/' . $candidate->photo) }}" alt="{{ $candidate->name }}" class="h-24 w-20 rounded-lg object-cover">
                                            <div class="min-w-0">
                                                <h2 id="profile-title-{{ $candidate->id }}" class="text-xl font-semibold break-words">{{ $candidate->name }}</h2>
                                                <p class="text-sm text-[#A1A1AA]">Visi &amp; Misi Kandidat</p>
                                            </div>
                                        </div>
                                        <section class="mb-5">
                                            <h3 class="mb-2 font-semibold text-[#A5B4FC]">Visi</h3>
                                            <p class="whitespace-pre-wrap break-words text-sm leading-relaxed">{{ filled($candidate->vision) ? $candidate->vision : 'Belum diisi.' }}</p>
                                        </section>
                                        <section class="mb-5">
                                            <h3 class="mb-2 font-semibold text-[#A5B4FC]">Misi</h3>
                                            <p class="whitespace-pre-wrap break-words text-sm leading-relaxed">{{ filled($candidate->mission) ? $candidate->mission : 'Belum diisi.' }}</p>
                                        </section>
                                        <button type="button" data-profile-close autofocus class="w-full rounded-xl border border-[#3F3F46] px-4 py-3 text-sm font-semibold focus-visible:ring-2 focus-visible:ring-[#818CF8]">Tutup</button>
                                    </dialog>
                                @endif
                            </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <div id="voteSuccessScreen" class="hidden mx-auto max-w-lg rounded-2xl border border-[#22C55E]/30 bg-[#18181B] p-8 text-center">
                    <div class="mx-auto mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full border border-[#22C55E]/40 bg-[#22C55E]/15 text-[#22C55E]">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </div>
                    <h2 class="text-xl font-semibold tracking-tight text-[#FAFAFA]">
                        Voting berhasil! Terima kasih telah menggunakan hak suara Anda.
                    </h2>
                    <p class="mt-3 text-sm text-[#A1A1AA]">
                        Halaman akan kembali otomatis dalam 3 detik untuk pemilih berikutnya.
                    </p>
                </div>

                <div id="confirmVoteModal"
                     role="dialog"
                     aria-modal="true"
                     aria-labelledby="confirmModalTitle"
                     class="fixed inset-0 z-50 hidden items-center justify-center bg-[#09090B]/80 p-4 backdrop-blur-xs">
                    <div class="w-full max-w-md rounded-2xl border border-[#27272A] bg-[#18181B] p-6 shadow-2xl">
                        <div class="flex flex-col items-center text-center">
                            <div class="mb-4 h-48 w-36 overflow-hidden rounded-xl border border-[#27272A] bg-[#09090B]">
                                <img id="confirmCandidatePhoto" src="" alt="" class="h-full w-full object-cover">
                            </div>
                            <p id="confirmCandidateName" class="text-lg font-semibold text-[#FAFAFA]"></p>
                            <h3 id="confirmModalTitle" class="mt-2 text-sm text-[#A1A1AA]">
                                Apakah Anda yakin memilih kandidat ini?
                            </h3>
                        </div>

                        <div id="confirmModalError" role="alert" class="mt-4 hidden rounded-xl border border-[#EF4444]/40 bg-[#EF4444]/10 px-4 py-3 text-center text-xs text-[#EF4444]"></div>

                        <div class="mt-6 grid grid-cols-2 gap-3">
                            <button type="button"
                                    id="cancelVoteButton"
                                    class="inline-flex items-center justify-center rounded-xl border border-[#27272A] bg-[#09090B] px-4 py-2.5 text-sm font-medium text-[#FAFAFA] transition-colors hover:border-[#3F3F46] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8]">
                                Batalkan
                            </button>
                            <button type="button"
                                    id="submitVoteButton"
                                    class="inline-flex items-center justify-center rounded-xl bg-[#6366F1] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#818CF8] disabled:cursor-not-allowed disabled:opacity-60 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8]">
                                Ya, saya yakin
                            </button>
                        </div>

                        <div id="conflictReloadWrap" class="mt-3 hidden">
                            <button type="button"
                                    id="reloadKioskButton"
                                    class="inline-flex w-full items-center justify-center rounded-xl border border-[#27272A] bg-[#09090B] px-4 py-2 text-xs font-medium text-[#A1A1AA] hover:text-[#FAFAFA]">
                                Muat Ulang Halaman
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </main>
@endsection

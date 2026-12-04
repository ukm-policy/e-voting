@extends('layouts.admin')

@section('title', 'Dashboard Admin — ' . config('app.name', 'E-Voting Kiosk'))

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[#FAFAFA]">Dashboard Admin</h1>
                <p class="mt-1 text-sm text-[#A1A1AA]">{{ $setting->election_name }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                @if ($setting->is_voting_open)
                    <form method="POST" action="{{ route('admin.voting.status') }}" onsubmit="return confirm('Tutup voting sekarang? Pemilih tidak akan dapat mengirim suara baru setelah voting ditutup.');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_voting_open" value="0">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl border border-[#EAB308]/40 bg-[#EAB308]/15 px-4 py-2 text-sm font-semibold text-[#EAB308] transition-colors hover:bg-[#EAB308]/25 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#EAB308]">
                            Tutup Voting
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('admin.voting.status') }}" onsubmit="return confirm('Buka voting sekarang? Pastikan daftar kandidat dan foto sudah benar.');">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_voting_open" value="1">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl bg-[#6366F1] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#818CF8] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8]">
                            Buka Voting
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-[#22C55E]/40 bg-[#22C55E]/10 px-4 py-3 text-sm text-[#22C55E]">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl border border-[#EF4444]/40 bg-[#EF4444]/10 px-4 py-3 text-sm text-[#EF4444]">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-[#EF4444]/40 bg-[#EF4444]/10 px-4 py-3 text-sm text-[#EF4444]">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-[#27272A] bg-[#18181B] p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-[#A1A1AA]">Total Suara</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-[#FAFAFA]">{{ number_format($total_votes, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-[#27272A] bg-[#18181B] p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-[#A1A1AA]">Total Kandidat</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-[#FAFAFA]">{{ $total_candidates }}</p>
            </div>
            <div class="rounded-2xl border border-[#27272A] bg-[#18181B] p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-[#A1A1AA]">Status Voting</p>
                <div class="mt-3">
                    @if ($setting->is_voting_open)
                        <span class="inline-flex items-center gap-2 rounded-xl border border-[#22C55E]/30 bg-[#22C55E]/10 px-3 py-1 text-sm font-medium text-[#22C55E]">
                            <span class="h-2 w-2 rounded-full bg-[#22C55E]"></span>
                            Voting Dibuka
                        </span>
                    @else
                        <span class="inline-flex items-center gap-2 rounded-xl border border-[#27272A] bg-[#09090B] px-3 py-1 text-sm font-medium text-[#A1A1AA]">
                            <span class="h-2 w-2 rounded-full bg-[#A1A1AA]"></span>
                            Voting Ditutup
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-[#27272A] bg-[#18181B] p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-[#FAFAFA]">Grafik Perolehan Suara</h2>
                    <span class="text-xs text-[#A1A1AA]">Data aktual saat halaman dimuat</span>
                </div>

                @if (count($candidates) === 0)
                    <div class="flex h-64 items-center justify-center rounded-xl border border-dashed border-[#27272A] bg-[#09090B] p-6 text-center text-sm text-[#A1A1AA]">
                        Belum ada kandidat. Tambahkan kandidat di menu Kandidat untuk melihat grafik perolehan suara.
                    </div>
                @else
                    <div class="relative h-64">
                        <canvas id="votesChart" data-candidates='@json($candidates)' aria-label="Grafik batang perolehan suara"></canvas>
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-[#27272A] bg-[#18181B] p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-base font-semibold text-[#FAFAFA]">Tabel Perolehan Suara</h2>
                    <a href="{{ route('admin.candidates.index') }}" class="text-xs font-medium text-[#818CF8] hover:underline">
                        Kelola Kandidat
                    </a>
                </div>

                @if (count($candidates) === 0)
                    <div class="flex h-64 items-center justify-center rounded-xl border border-dashed border-[#27272A] bg-[#09090B] p-6 text-center text-sm text-[#A1A1AA]">
                        Belum ada data kandidat.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-[#27272A] text-xs uppercase tracking-wider text-[#A1A1AA]">
                                    <th class="pb-3 pr-4 font-medium">Kandidat</th>
                                    <th class="pb-3 px-4 text-right font-medium">Suara</th>
                                    <th class="pb-3 pl-4 text-right font-medium">Persentase</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#27272A]">
                                @foreach ($candidates as $candidate)
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-[#FAFAFA]">
                                            {{ $candidate['name'] }}
                                        </td>
                                        <td class="py-3 px-4 text-right tabular-nums text-[#FAFAFA]">
                                            {{ number_format($candidate['votes'], 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 pl-4 text-right tabular-nums text-[#A1A1AA]">
                                            {{ number_format($candidate['percentage'], 1, ',', '.') }}%
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <section class="rounded-2xl border border-[#EF4444]/30 bg-[#18181B] p-6">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-[#EF4444]">Tindakan Berbahaya — Reset Suara</h2>
                <p class="mt-1 text-sm text-[#A1A1AA]">
                    Menghapus seluruh suara yang masuk tanpa menghapus daftar kandidat. Tindakan ini tidak dapat dibatalkan dari aplikasi. Disarankan melakukan backup database sebelum reset.
                </p>
            </div>

            @if ($setting->is_voting_open)
                <div class="rounded-xl border border-[#27272A] bg-[#09090B] px-4 py-3 text-sm text-[#A1A1AA]">
                    Tutup voting terlebih dahulu untuk mengaktifkan fitur reset suara.
                </div>
            @else
                <form method="POST" action="{{ route('admin.votes.reset') }}" class="space-y-4 max-w-md" onsubmit="return confirm('Yakin ingin menghapus seluruh suara masuk? Tindakan ini tidak dapat dibatalkan.');">
                    @csrf

                    <div>
                        <label for="reset_password" class="mb-1.5 block text-sm font-medium text-[#FAFAFA]">
                            Konfirmasi Password Admin
                        </label>
                        <input id="reset_password"
                               name="password"
                               type="password"
                               autocomplete="current-password"
                               required
                               class="w-full rounded-xl border border-[#27272A] bg-[#09090B] px-3.5 py-2.5 text-sm text-[#FAFAFA] placeholder-[#A1A1AA]/60 focus:border-[#EF4444] focus:outline-none focus:ring-2 focus:ring-[#EF4444]/40">
                    </div>

                    <label class="flex items-start gap-2.5 text-sm text-[#A1A1AA] cursor-pointer">
                        <input type="checkbox"
                               name="confirm_reset"
                               value="1"
                               required
                               class="mt-0.5 h-4 w-4 rounded border-[#27272A] bg-[#09090B] text-[#EF4444] focus:ring-[#EF4444]">
                        <span>Saya memahami seluruh data suara akan dihapus permanen dan sudah mengamankan hasil/backup bila diperlukan.</span>
                    </label>

                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-xl border border-[#EF4444]/50 bg-[#EF4444]/15 px-4 py-2 text-sm font-semibold text-[#EF4444] transition-colors hover:bg-[#EF4444] hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#EF4444]">
                        Reset Seluruh Suara
                    </button>
                </form>
            @endif
        </section>
    </div>
@endsection

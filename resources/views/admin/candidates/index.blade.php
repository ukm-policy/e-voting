@extends('layouts.admin')

@section('title', 'Manajemen Kandidat — ' . config('app.name', 'E-Voting Kiosk'))

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-[#FAFAFA]">Manajemen Kandidat</h1>
                <p class="mt-1 text-sm text-[#A1A1AA]">Kelola daftar kandidat ketua organisasi beserta foto profil lokal.</p>
            </div>

            @if (! $is_roster_locked)
                <a href="{{ route('admin.candidates.create') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-[#6366F1] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#818CF8] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8]">
                    + Tambah Kandidat
                </a>
            @endif
        </div>

        @if ($is_roster_locked)
            <div role="status" class="rounded-xl border border-[#EAB308]/40 bg-[#EAB308]/10 px-4 py-3 text-sm text-[#EAB308]">
                @if ($setting->is_voting_open)
                    Daftar kandidat terkunci karena voting sedang dibuka. Tutup voting terlebih dahulu (dan pastikan belum ada suara) untuk mengubah kandidat.
                @else
                    Daftar kandidat terkunci karena sudah ada {{ number_format($total_votes, 0, ',', '.') }} suara masuk. Lakukan reset suara di Dashboard jika ingin mengubah daftar kandidat.
                @endif
            </div>
        @endif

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

        @if ($candidates->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#27272A] bg-[#18181B] p-10 text-center">
                <p class="text-sm font-medium text-[#FAFAFA]">Belum ada kandidat terdaftar</p>
                <p class="mt-1 text-sm text-[#A1A1AA]">Tambahkan minimal dua kandidat sebelum membuka voting.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-[#27272A] bg-[#18181B]">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-[#27272A] text-xs uppercase tracking-wider text-[#A1A1AA]">
                                <th class="px-6 py-3.5 font-medium">Foto</th>
                                <th class="px-6 py-3.5 font-medium">Nama Kandidat</th>
                                <th class="px-6 py-3.5 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#27272A]">
                            @foreach ($candidates as $candidate)
                                <tr>
                                    <td class="px-6 py-4">
                                        <img src="{{ asset('storage/' . $candidate->photo) }}"
                                             alt="{{ $candidate->name }}"
                                             class="h-16 w-14 rounded-xl border border-[#27272A] object-cover bg-[#09090B]">
                                    </td>
                                    <td class="px-6 py-4 font-medium text-[#FAFAFA]">
                                        {{ $candidate->name }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @if (! $is_roster_locked)
                                            <div class="inline-flex items-center gap-2">
                                                <a href="{{ route('admin.candidates.edit', $candidate) }}"
                                                   class="rounded-xl border border-[#27272A] bg-[#09090B] px-3 py-1.5 text-xs font-medium text-[#FAFAFA] transition-colors hover:border-[#6366F1] hover:text-[#818CF8]">
                                                    Edit
                                                </a>
                                                <form method="POST" action="{{ route('admin.candidates.destroy', $candidate) }}" onsubmit="return confirm('Hapus kandidat {{ addslashes($candidate->name) }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="rounded-xl border border-[#27272A] bg-[#09090B] px-3 py-1.5 text-xs font-medium text-[#EF4444] transition-colors hover:border-[#EF4444]/60 hover:bg-[#EF4444]/10">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-[#A1A1AA]">Terkunci</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection

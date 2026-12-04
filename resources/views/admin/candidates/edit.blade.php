@extends('layouts.admin')

@section('title', 'Edit Kandidat — ' . config('app.name', 'E-Voting Kiosk'))

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-8 sm:px-6">
        <div class="mb-6">
            <a href="{{ route('admin.candidates.index') }}" class="text-sm text-[#A1A1AA] hover:text-[#FAFAFA]">
                &larr; Kembali ke Daftar Kandidat
            </a>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-[#FAFAFA]">Edit Kandidat</h1>
        </div>

        <div class="rounded-2xl border border-[#27272A] bg-[#18181B] p-6">
            <form method="POST" action="{{ route('admin.candidates.update', $candidate) }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-[#FAFAFA]">
                        Nama Kandidat
                    </label>
                    <input id="name"
                           name="name"
                           type="text"
                           value="{{ old('name', $candidate->name) }}"
                           maxlength="150"
                           required
                           autofocus
                           class="w-full rounded-xl border border-[#27272A] bg-[#09090B] px-3.5 py-2.5 text-sm text-[#FAFAFA] placeholder-[#A1A1AA]/60 focus:border-[#6366F1] focus:outline-none focus:ring-2 focus:ring-[#6366F1]/40">
                    @error('name')
                        <p class="mt-1.5 text-xs text-[#EF4444]">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="photo" class="mb-1.5 block text-sm font-medium text-[#FAFAFA]">
                        Ganti Foto Kandidat (Opsional, JPG/PNG, maks. 2 MB)
                    </label>
                    <input id="photo"
                           name="photo"
                           type="file"
                           accept="image/jpeg,image/png"
                           class="block w-full rounded-xl border border-[#27272A] bg-[#09090B] px-3.5 py-2 text-sm text-[#A1A1AA] file:mr-4 file:rounded-lg file:border-0 file:bg-[#27272A] file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-[#FAFAFA] hover:file:bg-[#3F3F46]">
                    <p id="photoClientError" class="mt-1.5 hidden text-xs text-[#EF4444]"></p>
                    @error('photo')
                        <p class="mt-1.5 text-xs text-[#EF4444]">{{ $message }}</p>
                    @enderror

                    <div class="mt-4">
                        <p class="mb-2 text-xs font-medium text-[#A1A1AA]">Preview Foto</p>
                        <div class="flex h-48 w-36 items-center justify-center overflow-hidden rounded-xl border border-[#27272A] bg-[#09090B]">
                            <img id="photoPreview"
                                 src="{{ asset('storage/' . $candidate->photo) }}"
                                 alt="{{ $candidate->name }}"
                                 class="h-full w-full object-cover">
                        </div>
                    </div>
                </div>

                @include('admin.candidates.profile-fields', ['candidate' => $candidate])

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.candidates.index') }}"
                       class="rounded-xl border border-[#27272A] bg-[#09090B] px-4 py-2 text-sm font-medium text-[#FAFAFA] transition-colors hover:border-[#3F3F46]">
                        Batalkan
                    </a>
                    <button type="submit"
                            class="rounded-xl bg-[#6366F1] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#818CF8] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

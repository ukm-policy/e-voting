@foreach (['vision' => ['Visi', 2000], 'mission' => ['Misi', 5000]] as $field => [$label, $limit])
    <div>
        <label for="{{ $field }}" class="mb-2 block text-sm font-medium text-[#FAFAFA]">{{ $label }} Kandidat <span class="text-[#A1A1AA]">(opsional)</span></label>
        <textarea id="{{ $field }}" name="{{ $field }}" rows="{{ $field === 'vision' ? 4 : 7 }}" maxlength="{{ $limit }}" data-profile-counter="{{ $field }}Count"
                  aria-describedby="{{ $field }}Count" class="w-full rounded-xl border border-[#27272A] bg-[#09090B] px-4 py-3 text-sm text-[#FAFAFA] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8]">{{ old($field, $candidate?->{$field} ?? '') }}</textarea>
        <div class="mt-1 flex justify-between gap-2 text-xs text-[#A1A1AA]">
            <span>{{ $field === 'mission' ? 'Tulis setiap poin misi pada baris baru.' : 'Tuliskan visi kandidat.' }}</span>
            <span id="{{ $field }}Count">Maks. {{ $limit }} karakter</span>
        </div>
        @error($field)
            <p class="mt-1 text-sm text-[#EF4444]">{{ $message }}</p>
        @enderror
    </div>
@endforeach

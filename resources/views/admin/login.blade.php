@extends('layouts.admin')

@section('title', 'Login Admin — ' . config('app.name', 'E-Voting Kiosk'))

@section('content')
    <div class="flex min-h-screen items-center justify-center px-4 py-12">
        <div class="w-full max-w-md rounded-2xl border border-[#27272A] bg-[#18181B] p-6 sm:p-8 shadow-lg">
            <div class="mb-6 text-center">
                <div class="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl border border-[#6366F1]/30 bg-[#6366F1]/15 text-[#818CF8]">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </div>
                <h1 class="text-xl font-semibold tracking-tight text-[#FAFAFA]">Login Admin</h1>
                <p class="mt-1 text-sm text-[#A1A1AA]">Masuk untuk mengelola pemilihan dan memantau hasil.</p>
            </div>

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-[#EF4444]/40 bg-[#EF4444]/10 px-4 py-3 text-sm text-[#EF4444]">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="mb-1.5 block text-sm font-medium text-[#FAFAFA]">
                        Username
                    </label>
                    <input id="username"
                           name="username"
                           type="text"
                           value="{{ old('username') }}"
                           autocomplete="username"
                           required
                           autofocus
                           class="w-full rounded-xl border border-[#27272A] bg-[#09090B] px-3.5 py-2.5 text-sm text-[#FAFAFA] placeholder-[#A1A1AA]/60 transition-colors focus:border-[#6366F1] focus:outline-none focus:ring-2 focus:ring-[#6366F1]/40">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-[#FAFAFA]">
                        Password
                    </label>
                    <input id="password"
                           name="password"
                           type="password"
                           autocomplete="current-password"
                           required
                           class="w-full rounded-xl border border-[#27272A] bg-[#09090B] px-3.5 py-2.5 text-sm text-[#FAFAFA] placeholder-[#A1A1AA]/60 transition-colors focus:border-[#6366F1] focus:outline-none focus:ring-2 focus:ring-[#6366F1]/40">
                </div>

                <button type="submit"
                        class="mt-2 inline-flex w-full items-center justify-center rounded-xl bg-[#6366F1] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#818CF8] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#818CF8] focus-visible:ring-offset-2 focus-visible:ring-offset-[#18181B]">
                    Masuk
                </button>
            </form>
        </div>
    </div>
@endsection

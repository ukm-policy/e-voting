<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin — ' . config('app.name', 'E-Voting Kiosk'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#09090B] text-[#FAFAFA] antialiased selection:bg-[#6366F1] selection:text-white">
    <div class="min-h-screen flex flex-col">
        @auth
            <header class="border-b border-[#27272A] bg-[#18181B]">
                <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6">
                    <div class="flex items-center gap-6">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 text-base font-semibold tracking-tight text-[#FAFAFA]">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[#6366F1]/15 text-[#818CF8] border border-[#6366F1]/30">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                            </span>
                            <span>E-Voting Admin</span>
                        </a>
                        <nav aria-label="Navigasi Admin" class="flex items-center gap-1">
                            <a href="{{ route('admin.dashboard') }}"
                               class="rounded-xl px-3 py-1.5 text-sm font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-[#6366F1]/15 text-[#818CF8]' : 'text-[#A1A1AA] hover:bg-[#27272A]/60 hover:text-[#FAFAFA]' }}">
                                Dashboard
                            </a>
                            <a href="{{ route('admin.candidates.index') }}"
                               class="rounded-xl px-3 py-1.5 text-sm font-medium transition-colors {{ request()->routeIs('admin.candidates.*') ? 'bg-[#6366F1]/15 text-[#818CF8]' : 'text-[#A1A1AA] hover:bg-[#27272A]/60 hover:text-[#FAFAFA]' }}">
                                Kandidat
                            </a>
                        </nav>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="hidden text-xs text-[#A1A1AA] sm:inline">
                            Masuk sebagai <strong class="font-medium text-[#FAFAFA]">{{ auth()->user()->username }}</strong>
                        </span>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#27272A] bg-[#09090B] px-3 py-1.5 text-sm font-medium text-[#FAFAFA] transition-colors hover:border-[#EF4444]/60 hover:text-[#EF4444] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#6366F1]">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </header>
        @endauth

        <main class="flex-1">
            @yield('content')
        </main>
    </div>
</body>
</html>

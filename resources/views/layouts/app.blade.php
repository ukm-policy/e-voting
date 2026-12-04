<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'E-Voting Kiosk'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#09090B] text-[#FAFAFA] antialiased selection:bg-[#6366F1] selection:text-white">
    <div class="min-h-screen flex flex-col">
        @yield('content')
    </div>
</body>
</html>

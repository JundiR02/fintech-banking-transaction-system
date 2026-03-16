<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Banking App')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 min-h-screen">

    {{-- Navbar --}}
    <nav class="bg-white shadow-sm border-b border-gray-200">
        <div class="max-w-5xl mx-auto px-4 py-3 flex justify-between items-center">

            {{-- Logo --}}
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-blue-600 text-lg">
                🏦 Banking App
            </a>

            {{-- Menu --}}
            <div class="flex items-center gap-6">
                <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-blue-600 transition">Dashboard</a>
                <a href="{{ url('/history') }}" class="text-sm text-gray-600 hover:text-blue-600 transition">Riwayat</a>
                <a href="{{ url('/pin') }}" class="text-sm text-gray-600 hover:text-blue-600 transition">PIN</a>

                @if(auth()->user()->is_admin)
                    <a href="{{ route('admin.dashboard') }}" class="text-sm text-yellow-600 font-bold hover:text-yellow-700 transition">
                        ⚡ Admin
                    </a>
                @endif

                {{-- User dropdown --}}
                <div class="flex items-center gap-2 border-l border-gray-200 pl-4">
                    <span class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="text-sm text-red-400 hover:text-red-600 transition">Logout</button>
                    </form>
                </div>
            </div>

        </div>
    </nav>

    {{-- Content --}}
    <main class="max-w-5xl mx-auto px-4 py-8">

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="mb-6 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 text-sm">
                ✓ {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">
                ✕ {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

</body>
</html>
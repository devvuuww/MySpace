<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Home') — MySpace UPH</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/brand/favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/brand/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/myspace.css') }}">
    <script>
        (function () {
            function disableAutocomplete(root) {
                if (!root || !root.querySelectorAll) return;
                if (root.matches && root.matches('form, input, textarea, select') && !root.hasAttribute('autocomplete')) {
                    root.setAttribute('autocomplete', 'off');
                }
                root.querySelectorAll('form, input, textarea, select').forEach(function (el) {
                    if (!el.hasAttribute('autocomplete')) {
                        el.setAttribute('autocomplete', 'off');
                    }
                });
            }
            document.addEventListener('DOMContentLoaded', function () {
                disableAutocomplete(document);
                if (document.body && typeof MutationObserver !== 'undefined') {
                    var observer = new MutationObserver(function (mutations) {
                        mutations.forEach(function (m) {
                            m.addedNodes.forEach(function (node) {
                                if (node.nodeType === 1) {
                                    disableAutocomplete(node);
                                }
                            });
                        });
                    });
                    observer.observe(document.body, { childList: true, subtree: true });
                }
            });
        })();
    </script>
    @yield('head')
</head>
<body class="bg-[#F6F7FB] text-[#1F0B3D] antialiased min-h-screen flex flex-col md:flex-row">
    {{-- Sidebar & Mobile Header --}}
    @include('partials.sidebar')

    {{-- Main Content Wrapper --}}
    <div class="flex-1 flex flex-col min-w-0 md:ml-[248px]">
        {{-- Top Bar on Content Pages --}}
        <header class="bg-white border-b border-[#E6E8F0] px-4 sm:px-8 h-16 flex items-center justify-between gap-4 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <span class="text-lg sm:text-xl font-extrabold text-[#1F0B3D] truncate">
                    @hasSection('topbar-title')
                        @yield('topbar-title')
                    @else
                        @yield('title', 'Home')
                    @endif
                </span>
                @yield('topbar-left')
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                @auth
                    @php
                        $user = auth()->user();
                        $initials = collect(explode(' ', $user->name))
                            ->filter()
                            ->map(fn($w) => strtoupper(substr($w, 0, 1)))
                            ->take(2)
                            ->implode('');
                        $roleLabel = match($user->role) {
                            'GA_STAFF' => 'GA Staff',
                            'ITD_ADMIN' => 'ITD Admin',
                            default => 'Requester · ' . ucfirst($user->requester_type ?? 'Student'),
                        };
                    @endphp
                    <span class="hidden sm:inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">
                        AY 2026/2027
                    </span>
                    <span class="inline-flex items-center px-2.5 sm:px-3 py-1 rounded-full text-xs font-bold bg-[#FFF3EC] text-[#FF6B1A] border border-[#FFD8B8]">
                        WIB Zone (UTC+7)
                    </span>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 pl-1 hover:opacity-90 transition-opacity" title="Edit Profile">
                        <div class="hidden lg:block text-right leading-tight">
                            <div class="text-xs font-bold text-[#1F0B3D]">{{ $user->name }}</div>
                            <div class="text-[11px] text-[#6B7280]">{{ $roleLabel }}</div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-[#5B2BD6] text-white text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $initials ?: 'U' }}
                        </div>
                    </a>
                @endauth
                @yield('topbar-right')
            </div>
        </header>

        {{-- Main Content Area --}}
        <main class="flex-1 w-full max-w-[1120px] mx-auto px-4 sm:px-8 py-6 sm:py-8">
            <x-flash />
            @yield('content')
        </main>
    </div>

    <script>
        function openSidebar() {
            var sb = document.getElementById('msSidebar');
            var ov = document.getElementById('msSidebarOverlay');
            if (sb) sb.classList.remove('-translate-x-full');
            if (ov) ov.classList.remove('hidden');
        }
        function closeSidebar() {
            var sb = document.getElementById('msSidebar');
            var ov = document.getElementById('msSidebarOverlay');
            if (sb) sb.classList.add('-translate-x-full');
            if (ov) ov.classList.add('hidden');
        }
    </script>
    <x-confirm-modal />
    @yield('scripts')
</body>
</html>

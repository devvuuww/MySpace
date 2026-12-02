@auth
@php
    $user = auth()->user();
    $initials = collect(explode(' ', $user->name))
        ->filter()
        ->map(fn($w) => strtoupper(substr($w, 0, 1)))
        ->take(2)
        ->implode('');
    $isGA = $user->isGaStaff();
    $isAdmin = $user->isItdAdmin();
    $isRequester = !$isGA && !$isAdmin;

    // Determine whether we are on Home vs Rooms for requester
    $onHomePage = request()->routeIs('home')
        || request('section') === 'home'
        || (request()->routeIs('rooms.index')
            && !request()->hasAny(['view', 'sort', 'category', 'capacity', 'date', 'start_time', 'end_time', 'from', 'to', 'section'])
            && in_array(session()->previousRoute(), ['home', 'login', 'dev.login', 'auth.google.callback']));

    $onRoomsPage = (request()->routeIs('rooms.index') && !$onHomePage) || request()->routeIs('rooms.show');

    $pendingBookings = 0;
    $pendingBanners = 0;
    $pendingVerify = 0;
    if ($isGA) {
        $pendingBookings = \App\Models\Request::where('request_type', 'ROOM_BOOKING')->where('status', 'PENDING')->count();
        $pendingBanners  = \App\Models\Request::where('request_type', 'BANNER_REQUEST')->where('status', 'PENDING')->count();
        $pendingVerify   = \App\Models\ClassroomVerification::whereNull('result')->count();
    }
@endphp

{{-- Mobile Top Bar (< 768px) --}}
<div class="md:hidden bg-[#1F0B3D] text-white px-4 h-14 flex items-center justify-between sticky top-0 z-30">
    <a href="{{ route('home') }}" class="inline-flex flex-col justify-center leading-none">
        <x-brand-logo variant="dark" size="sm" />
        <span class="block text-[9px] font-bold tracking-widest uppercase text-purple-300 mt-0.5">
            @if($isGA) GA STAFF PORTAL
            @elseif($isAdmin) ITD UPH PORTAL
            @else UPH PORTAL
            @endif
        </span>
    </a>
    <button type="button" onclick="openSidebar()" class="p-2 rounded-lg text-white hover:bg-white/10 focus:outline-none" aria-label="Toggle navigation menu">
        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
    </button>
</div>

{{-- Mobile Backdrop Overlay --}}
<div id="msSidebarOverlay" onclick="closeSidebar()" class="hidden md:hidden fixed inset-0 bg-black/50 z-40"></div>

{{-- Left Sidebar --}}
<aside id="msSidebar" class="fixed inset-y-0 left-0 z-50 w-[248px] bg-[#1F0B3D] text-white flex flex-col justify-between transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out">
    <div>
        {{-- Top Logo --}}
        <div class="px-5 pt-6 pb-5 border-b border-white/10 flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex flex-col items-start group min-w-0">
                <x-brand-logo variant="dark" size="md" />
                <div class="text-[10px] font-bold tracking-widest uppercase text-purple-300 mt-1.5">
                    @if($isGA) GA STAFF PORTAL
                    @elseif($isAdmin) ITD UPH PORTAL
                    @else UPH PORTAL
                    @endif
                </div>
            </a>
            <button type="button" onclick="closeSidebar()" class="md:hidden p-1.5 rounded-lg text-purple-200 hover:text-white" aria-label="Close navigation menu">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        {{-- Navigation Links --}}
        <nav class="px-3 py-4 space-y-1" aria-label="Main Navigation">
            @if($isRequester)
                <a href="{{ route('rooms.index', ['section' => 'home']) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $onHomePage ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259] hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>Home</span>
                </a>

                <a href="{{ route('rooms.index', ['view' => request('view', 'grid')]) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $onRoomsPage ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259] hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="4" y="2" width="16" height="20" rx="2"/><line x1="9" y1="6" x2="9.01" y2="6"/><line x1="15" y1="6" x2="15.01" y2="6"/><line x1="9" y1="10" x2="9.01" y2="10"/><line x1="15" y1="10" x2="15.01" y2="10"/><line x1="9" y1="14" x2="9.01" y2="14"/><line x1="15" y1="14" x2="15.01" y2="14"/><path d="M9 22v-4h6v4"/>
                    </svg>
                    <span>Rooms</span>
                </a>

                <a href="{{ route('bookings.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('bookings.*') || request()->routeIs('checkin.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259] hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span>Bookings</span>
                </a>

                <a href="{{ route('banners.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('banners.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259] hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>
                    </svg>
                    <span>Banners</span>
                </a>

                <a href="{{ route('blacklist.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ request()->routeIs('blacklist.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259] hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
                    </svg>
                    <span>Blacklist</span>
                </a>

            @elseif($isGA)
                <a href="{{ route('ga.dashboard') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.dashboard') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">
                    <span>Dashboard</span>
                    @if($pendingBookings + $pendingBanners > 0)
                        <span class="px-2 py-0.5 text-[11px] rounded-full bg-[#FF6B1A] text-white font-bold">{{ $pendingBookings + $pendingBanners }}</span>
                    @endif
                </a>
                <a href="{{ route('ga.availability.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.availability.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Availability</a>
                <a href="{{ route('ga.verification.index') }}" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.verification.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">
                    <span>Verify Classrooms</span>
                    @if($pendingVerify > 0)
                        <span class="px-2 py-0.5 text-[11px] rounded-full bg-red-500 text-white font-bold">{{ $pendingVerify }}</span>
                    @endif
                </a>
                <a href="{{ route('ga.rooms.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.rooms.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Rooms</a>
                <a href="{{ route('ga.equipment.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.equipment.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Equipment</a>
                <a href="{{ route('ga.templates.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.templates.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Templates</a>
                <a href="{{ route('ga.penalties.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.penalties.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Penalties</a>
                <a href="{{ route('ga.decision-history.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('ga.decision-history.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Decision History</a>

            @elseif($isAdmin)
                <a href="{{ route('admin.users.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('admin.users.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Users</a>
                <a href="{{ route('admin.semesters.index') }}" class="flex items-center px-3.5 py-2.5 rounded-xl text-sm font-semibold {{ request()->routeIs('admin.semesters.*') ? 'bg-[#3B1878] text-white border-l-4 border-[#FF6B1A] pl-2.5 font-bold' : 'text-purple-200 hover:bg-[#2D1259]' }}">Semesters</a>
            @endif
        </nav>
    </div>

    {{-- Bottom User Block + WIB Chip --}}
    <div class="p-4 border-t border-white/10">
        <div class="mb-3">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/10 text-purple-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                WIB (UTC+7)
            </span>
        </div>
        <div class="flex items-center justify-between gap-2.5">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 flex-1 group">
                <div class="w-9 h-9 rounded-full bg-[#5B2BD6] text-white font-bold text-xs flex items-center justify-center shrink-0 ring-2 ring-purple-400/30">
                    {{ $initials ?: 'U' }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate group-hover:underline">{{ $user->name }}</div>
                    <div class="text-[11px] text-purple-300 truncate">
                        @if($isGA) GA Staff
                        @elseif($isAdmin) ITD Admin
                        @else Requester · {{ ucfirst($user->requester_type ?? 'Student') }}
                        @endif
                    </div>
                </div>
            </a>
            @if(request()->routeIs('ga.penalties.*', 'ga.decision-history.show'))
                <button type="button"
                        onclick="fetch('{{ route('logout') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } }).then(function() { window.location.href = '{{ route('login') }}'; });"
                        class="p-2 rounded-lg text-purple-300 hover:text-white hover:bg-white/10 transition-colors shrink-0"
                        title="Sign out"
                        aria-label="Sign out">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </button>
            @else
                <form autocomplete="off" action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" class="p-2 rounded-lg text-purple-300 hover:text-white hover:bg-white/10 transition-colors" title="Sign out" aria-label="Sign out">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                    </button>
                </form>
            @endif
        </div>
    </div>
</aside>
@endauth


{{--
    Komponen Navbar
    Lokasi : resources/views/components/navbar.blade.php
--}}
@props(['name' => 'Fikri', 'role' => 'Admin', 'withSidebar' => true, 'guest' => false])

@php
    $isLoggedIn = auth()->check();
    $account = $isLoggedIn ? auth()->user() : null;
    $isAdmin = $account?->role === 'admin';
    $dashboardUrl = $isAdmin ? route('admin.dashboard') : route('dashboard');

    $navbarNotifications = collect();
    $statusLabels = [
        'open'      => 'Tiket Baru',
        'confirmed' => 'Dikonfirmasi',
        'process'   => 'Diproses',
        'completed' => 'Selesai',
        'failed'    => 'Rusak / Gagal',
        'canceled'  => 'Dibatalkan',
    ];
    $statusBadgeClasses = [
        'open'      => 'bg-sky-100 text-sky-700',
        'confirmed' => 'bg-amber-100 text-amber-700',
        'process'   => 'bg-indigo-100 text-indigo-700',
        'completed' => 'bg-emerald-100 text-emerald-700',
        'failed'    => 'bg-rose-100 text-rose-700',
        'canceled'  => 'bg-slate-100 text-slate-600',
    ];

    if ($isLoggedIn && $withSidebar) {
        $threeDaysAgo = now()->subDays(3);

        if ($isAdmin) {
            // Admin: tiket terbaru maksimal 3 hari terakhir
            $navbarNotifications = \App\Models\Ticket::with(['device:id,nama_device,kode_device', 'reporter:id,nama'])
                ->where('updated_at', '>=', $threeDaysAgo)
                ->latest('updated_at')
                ->limit(6)
                ->get()
                ->map(fn ($t) => [
                    'code'     => $t->kode_ticket,
                    'title'    => $t->judul,
                    'subtitle' => ($t->device?->nama_device ?? 'Perangkat') . ' · Pelapor: ' . ($t->reporter?->nama ?? '-'),
                    'status'   => $statusLabels[$t->status] ?? ucfirst($t->status),
                    'badge'    => $statusBadgeClasses[$t->status] ?? 'bg-slate-100 text-slate-600',
                    'time'     => ($t->updated_at ?? $t->created_at)?->diffForHumans() ?? '',
                    'url'      => route('admin.tickets.show', $t),
                ]);
        } else {
            // User: aktivitas tiket terbaru milik user maksimal 3 hari terakhir
            $navbarNotifications = \App\Models\Ticket::with(['device:id,nama_device,kode_device', 'technician:id,nama'])
                ->whereHas('reporter', fn ($q) => $q->where('id', $account->id))
                ->where('updated_at', '>=', $threeDaysAgo)
                ->latest('updated_at')
                ->limit(6)
                ->get()
                ->map(fn ($t) => [
                    'code'     => $t->kode_ticket,
                    'title'    => $t->judul,
                    'subtitle' => ($t->device?->nama_device ?? 'Perangkat') . ($t->technician ? ' · Teknisi: ' . $t->technician->nama : ''),
                    'status'   => $statusLabels[$t->status] ?? ucfirst($t->status),
                    'badge'    => $statusBadgeClasses[$t->status] ?? 'bg-slate-100 text-slate-600',
                    'time'     => ($t->updated_at ?? $t->created_at)?->diffForHumans() ?? '',
                    'url'      => route('tickets.mine.show', $t),
                ]);
        }
    }
@endphp

@if ($isLoggedIn)
    @php
        $accountSettings = [
            'profile' => [
                'nama'  => $account->nama,
                'email' => $account->email,
                'role'  => $account->role,
            ],
        ];
    @endphp
    <div
        x-data="accountSettingsModal(
            @js($accountSettings),
            @js(csrf_token()),
            @js(route('account-settings.profile.update')),
            @js(route('account-settings.password.update'))
        )"
        @open-account-settings.window="openModal($event.detail?.tab || 'profile')"
        @keydown.escape.window="if (isOpen) closeModal()"
    >
@endif

{{-- h-16 sama dengan area logo di sidebar, jadi garis bawahnya sejajar --}}
<header class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 md:px-6">
    <div class="flex min-w-0 flex-1 items-center gap-3 md:gap-6">
        @if ($withSidebar)
            {{-- Hamburger (mobile) di kiri atas --}}
            <button @click="sidebarOpen = true" class="rounded-lg p-1.5 text-slate-600 hover:bg-slate-100 md:hidden" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        @else
            {{-- Logo (dipakai kalau tidak ada sidebar) --}}
            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 text-lg font-bold text-[#10254a]">
                <svg class="h-7 w-7" viewBox="0 0 28 28" fill="#10254a" aria-hidden="true">
                    <path d="M14 3a11 11 0 000 22V3z"/>
                    <path d="M17 3.6a11 11 0 010 20.8V3.6z" opacity=".55"/>
                </svg>
                P-TAMS
            </a>
        @endif

        {{-- Global Search: hanya tampil untuk role Admin --}}
        @if ($isAdmin)
            <div x-data="navbarGlobalSearch(@js(route('admin.global-search')))"
                 @click.outside="open = false"
                 @keydown.escape.window="open = false"
                 class="relative hidden w-full max-w-xl sm:block">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="search"
                       x-model="query"
                       @input.debounce.250ms="search()"
                       @focus="if (query.trim().length >= 2) open = true"
                       placeholder="Cari device, kode tiket, atau user..."
                       class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-9 text-sm placeholder-slate-400 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#10254a]">

                <span x-show="loading" x-cloak class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400">
                    <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                </span>

                {{-- Dropdown Hasil Pencarian --}}
                <div x-show="open && query.trim().length >= 2" x-cloak x-transition.opacity
                     class="absolute left-0 right-0 top-full z-50 mt-2 max-h-96 overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-xl">
                    <template x-if="!loading && results.length === 0">
                        <div class="px-4 py-6 text-center text-xs text-slate-500">
                            Tidak ditemukan hasil untuk "<span class="font-semibold text-slate-700" x-text="query"></span>".
                        </div>
                    </template>

                    <template x-for="(item, idx) in results" :key="idx">
                        <a :href="item.url"
                           class="flex items-start justify-between gap-3 rounded-lg px-3.5 py-2.5 transition-colors hover:bg-slate-50">
                            <div class="min-w-0">
                                <span class="inline-block rounded px-2 py-0.5 text-[10px] font-bold"
                                      :class="{
                                          'bg-sky-100 text-sky-700': item.type === 'Device',
                                          'bg-amber-100 text-amber-700': item.type === 'Ticket',
                                          'bg-emerald-100 text-emerald-700': item.type === 'User'
                                      }"
                                      x-text="item.badge"></span>
                                <p class="mt-1 truncate text-xs font-bold text-slate-900" x-text="item.title"></p>
                                <p class="truncate text-[11px] text-slate-500" x-text="item.subtitle"></p>
                            </div>
                            <span class="mt-1 shrink-0 text-[11px] font-semibold text-[#10254a]">Buka &rarr;</span>
                        </a>
                    </template>
                </div>
            </div>
        @endif
    </div>

    <div class="flex shrink-0 items-center gap-3 sm:gap-4">
        @guest
            {{-- Belum login: tampilkan tombol Login --}}
            <a href="{{ route('login') }}" class="flex items-center gap-2 rounded-lg bg-[#10254a] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0b1b3a]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                Login
            </a>
        @else
            {{-- Tombol Dashboard (muncul saat di halaman tanpa sidebar seperti Scan QR) --}}
            @if (! $withSidebar)
                <a href="{{ $dashboardUrl }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-[#10254a] bg-white px-3.5 py-2 text-xs font-semibold text-[#10254a] transition-colors hover:bg-slate-50 sm:text-sm">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Dashboard
                </a>
            @endif

            @if ($withSidebar)
                {{-- Dropdown Notifikasi (Tiket Terbaru / Aktivitas Terbaru) --}}
                <div x-data="{ notifOpen: false }"
                     @click.outside="notifOpen = false"
                     @keydown.escape.window="notifOpen = false"
                     class="relative">
                    <button type="button"
                            @click="notifOpen = !notifOpen"
                            :aria-expanded="notifOpen"
                            class="relative inline-flex items-center justify-center rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#10254a]"
                            aria-label="Notifikasi">
                        <span class="relative inline-flex">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            @if ($navbarNotifications->isNotEmpty())
                                <span style="position: absolute; top: -1px; right: 0;" class="h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                            @endif
                        </span>
                    </button>

                    {{-- Popup dropdown merata ke kiri dari ikon lonceng --}}
                    <div x-show="notifOpen"
                         x-cloak
                         x-transition.opacity
                         style="right: 0; left: auto;"
                         class="fixed inset-x-3 top-16 z-50 mt-1 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:w-96">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">
                                    {{ $isAdmin ? 'Tiket Terbaru' : 'Aktivitas Terbaru' }}
                                </h3>
                                <p class="text-[11px] text-slate-500">
                                    {{ $isAdmin ? 'Laporan & pembaruan 3 hari terakhir' : 'Perkembangan tiket 3 hari terakhir' }}
                                </p>
                            </div>
                            <a href="{{ $isAdmin ? route('admin.tickets.index') : route('tickets.mine') }}"
                               class="text-xs font-semibold text-[#10254a] hover:underline">
                                Lihat semua
                            </a>
                        </div>

                        <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                            @forelse ($navbarNotifications as $item)
                                <a href="{{ $item['url'] }}"
                                   class="block px-4 py-3 transition-colors hover:bg-slate-50">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono text-[11px] font-bold text-[#10254a]">{{ $item['code'] }}</span>
                                        <span class="rounded-md px-2 py-0.5 text-[10px] font-semibold {{ $item['badge'] }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </div>
                                    <p class="mt-1 line-clamp-1 text-xs font-semibold text-slate-800">{{ $item['title'] }}</p>
                                    <div class="mt-1 flex items-center justify-between gap-2 text-[11px] text-slate-500">
                                        <span class="truncate">{{ $item['subtitle'] }}</span>
                                        <span class="shrink-0 text-[10px] text-slate-400">{{ $item['time'] }}</span>
                                    </div>
                                </a>
                            @empty
                                <div class="px-4 py-8 text-center text-xs text-slate-400">
                                    {{ $isAdmin ? 'Tidak ada tiket baru dalam 3 hari terakhir.' : 'Tidak ada aktivitas tiket dalam 3 hari terakhir.' }}
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Tombol Pengaturan Akun (Ganti Email & Password) --}}
                <button type="button" @click="openModal('profile')" class="rounded-lg p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#10254a]" aria-label="Pengaturan akun">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.3 4.3c.4-1.8 3-1.8 3.4 0a1.7 1.7 0 002.5 1.1c1.6-.9 3.3.8 2.4 2.4a1.7 1.7 0 001 2.5c1.8.4 1.8 3 0 3.4a1.7 1.7 0 00-1 2.5c.9 1.6-.8 3.3-2.4 2.4a1.7 1.7 0 00-2.5 1.1c-.4 1.8-3 1.8-3.4 0a1.7 1.7 0 00-2.5-1.1c-1.6.9-3.3-.8-2.4-2.4a1.7 1.7 0 00-1-2.5c-1.8-.4-1.8-3 0-3.4a1.7 1.7 0 001-2.5c-.9-1.6.8-3.3 2.4-2.4a1.7 1.7 0 002.5-1.1z"/><circle cx="12" cy="12" r="3" stroke-width="1.8"/></svg>
                </button>
            @endif

            <button type="button" @click="openModal('profile')" class="flex items-center gap-2.5 rounded-lg p-1 text-left transition-colors hover:bg-slate-50">
                <span x-text="initials(profile.nama)" class="flex h-9 w-9 items-center justify-center rounded-full bg-[#10254a] text-xs font-bold text-white"></span>
                <div class="hidden text-xs leading-tight sm:block">
                    <p class="text-sm font-bold text-slate-800" x-text="profile.nama"></p>
                    <p class="text-slate-500" x-text="formatRole(profile.role)"></p>
                </div>
            </button>
        @endguest
    </div>
</header>

@if ($isLoggedIn)
    <x-account-settings-modal />
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            @if ($isAdmin)
                Alpine.data('navbarGlobalSearch', (searchUrl) => ({
                    query: '',
                    results: [],
                    loading: false,
                    open: false,
                    controller: null,

                    async search() {
                        const q = this.query.trim();
                        if (q.length < 2) {
                            this.results = [];
                            this.open = false;
                            return;
                        }

                        if (this.controller) this.controller.abort();
                        this.controller = new AbortController();
                        this.loading = true;
                        this.open = true;

                        try {
                            const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                                headers: { Accept: 'application/json' },
                                signal: this.controller.signal,
                            });
                            if (!res.ok) return;
                            const data = await res.json();
                            this.results = data.results || [];
                        } catch (e) {
                            if (e.name !== 'AbortError') this.results = [];
                        } finally {
                            this.loading = false;
                        }
                    },
                }));
            @endif

            Alpine.data('accountSettingsModal', (settings, csrfToken, profileUrl, passwordUrl) => ({
                isOpen: false,
                activeTab: 'profile',
                profile: { ...settings.profile },
                profileForm: { ...settings.profile },
                csrfToken,
                profileUrl,
                passwordUrl,
                currentPassword: '',
                newPassword: '',
                newPasswordConfirmation: '',
                saving: null,
                toastMessage: '',
                toastType: 'success',
                toastTimer: null,

                openModal(tab = 'profile') {
                    this.profileForm = { ...this.profile };
                    this.selectTab(tab);
                    this.isOpen = true;
                },

                selectTab(tab) {
                    this.activeTab = ['profile', 'security'].includes(tab) ? tab : 'profile';
                },

                closeModal() {
                    this.isOpen = false;
                },

                initials(name) {
                    return (name || '')
                        .trim()
                        .split(/\s+/)
                        .slice(0, 2)
                        .map(part => part[0] || '')
                        .join('')
                        .toUpperCase() || 'US';
                },

                formatRole(role) {
                    return role ? role.charAt(0).toUpperCase() + role.slice(1) : '';
                },

                async request(url, method, body) {
                    const response = await fetch(url, {
                        method,
                        headers: {
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body,
                        credentials: 'same-origin',
                    });
                    const result = await response.json().catch(() => ({
                        message: `Permintaan gagal (HTTP ${response.status}).`,
                    }));

                    if (!response.ok) {
                        const error = new Error(result.message || 'Permintaan gagal.');
                        error.validationErrors = result.errors || null;
                        throw error;
                    }

                    return result;
                },

                errorMessage(error) {
                    return error.validationErrors
                        ? Object.values(error.validationErrors).flat().join(' ')
                        : error.message;
                },

                toast(message, type = 'success') {
                    this.toastMessage = message;
                    this.toastType = type;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => this.toastMessage = '', 4000);
                },

                async saveProfile(formElement) {
                    if (this.saving) return;

                    this.saving = 'profile';

                    try {
                        const result = await this.request(
                            this.profileUrl,
                            'POST',
                            new FormData(formElement),
                        );
                        this.profile = { ...this.profile, ...result.user };
                        this.profileForm = { ...this.profile };
                        this.toast(result.message);
                    } catch (error) {
                        this.toast(this.errorMessage(error), 'error');
                    } finally {
                        this.saving = null;
                    }
                },

                async savePassword(formElement) {
                    if (this.saving) return;

                    this.saving = 'password';

                    try {
                        const result = await this.request(
                            this.passwordUrl,
                            'POST',
                            new FormData(formElement),
                        );
                        formElement.reset();
                        this.currentPassword = '';
                        this.newPassword = '';
                        this.newPasswordConfirmation = '';
                        this.toast(result.message);
                    } catch (error) {
                        this.toast(this.errorMessage(error), 'error');
                    } finally {
                        this.saving = null;
                    }
                },
            }));
        });
    </script>
@endif
@extends('layouts.index')

@section('content')
@php
    $statusLabels = [
        'open' => 'Baru / Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'canceled' => 'Dibatalkan',
        'process' => 'Dalam Pengerjaan',
        'completed' => 'Normal/Berhasil',
        'failed' => 'Rusak',
    ];
    $statusClasses = [
        'open' => 'bg-sky-50 text-sky-700',
        'confirmed' => 'bg-amber-50 text-amber-700',
        'canceled' => 'bg-slate-100 text-slate-600',
        'process' => 'bg-indigo-50 text-indigo-700',
        'completed' => 'bg-emerald-50 text-emerald-700',
        'failed' => 'bg-rose-50 text-rose-700',
    ];
    $priorityLabels = ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Mendesak'];
    $priorityClasses = [
        'rendah' => 'text-emerald-700',
        'sedang' => 'text-amber-700',
        'tinggi' => 'text-rose-700',
    ];
    $statCards = [
        ['Total Tiket', 'total', 'Akumulasi keseluruhan tiket'],
        ['Tiket Baru', 'new', 'Belum ditangani'],
        ['Dalam Pengerjaan', 'in_process', 'Sedang ditangani'],
        ['Menunggu', 'waiting', 'Menunggu tindak lanjut'],
        ['Normal/Berhasil', 'completed', 'Sudah selesai ditangani'],
    ];
    $inputClass = 'w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-700 focus:border-transparent focus:outline-none focus:ring-2 focus:ring-[#10254a]';
@endphp

<div x-data="{ canceledModalOpen: false, canceledSearch: '' }"
     @keydown.escape.window="canceledModalOpen = false"
     class="flex h-screen overflow-hidden bg-[#fafafa] text-slate-800">
    <x-sidebar role="admin" active="ticket" />

    <div class="flex min-w-0 flex-1 flex-col">
        <x-navbar :name="auth()->user()->nama" role="Admin" />

        <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8">
            <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 md:text-3xl">Ticket</h1>
                    <p class="mt-1 text-sm text-slate-600">Pantau dan kelola seluruh aktivitas perangkat serta penanganan kerusakan</p>
                </div>

                {{-- Tombol Tiket Dibatalkan & Buat Ticket --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button"
                            @click="canceledModalOpen = true"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 sm:text-sm">
                        <svg class="h-4 w-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                        <span>Tiket Dibatalkan</span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-700">
                            {{ number_format(($canceledTickets ?? collect())->count()) }}
                        </span>
                    </button>

                    <a href="{{ route('admin.tickets.create') }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-[#10254a] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-[#0b1b3a] sm:text-sm">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Buat Ticket</span>
                    </a>
                </div>
            </div>

            @if (session('success'))
                <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
                @foreach ($statCards as [$label, $key, $caption])
                    <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <span class="text-sm font-semibold text-slate-800">{{ $label }}</span>
                        <div class="mt-3">
                            <div class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ number_format($stats[$key]) }}</div>
                            <p class="mt-1 text-[11px] font-medium text-slate-400">{{ $caption }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.tickets.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm md:p-5">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                    <label class="sm:col-span-2 lg:col-span-2">
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Cari tiket</span>
                        <input type="search" name="search" value="{{ $filters['search'] }}" placeholder="Kode, judul, perangkat, atau pelapor"
                               class="{{ $inputClass }}">
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Dari tanggal</span>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="{{ $inputClass }}">
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Sampai tanggal</span>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="{{ $inputClass }}">
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Prioritas</span>
                        <select name="priority" class="{{ $inputClass }}">
                            <option value="">Semua Prioritas</option>
                            @foreach ($priorityLabels as $value => $label)
                                <option value="{{ $value }}" @selected($filters['priority'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        <span class="mb-1.5 block text-xs font-semibold text-slate-600">Urutan</span>
                        <select name="sort" class="{{ $inputClass }}">
                            <option value="newest" @selected($filters['sort'] === 'newest')>Terbaru</option>
                            <option value="oldest" @selected($filters['sort'] === 'oldest')>Terlama</option>
                        </select>
                    </label>
                </div>
                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Menampilkan tiket aktif yang sedang menunggu maupun dalam proses penanganan.</p>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.tickets.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50">Reset</a>
                        <button type="submit" class="rounded-lg bg-[#10254a] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#0b1b3a]">Terapkan Filter</button>
                    </div>
                </div>
                @if ($errors->any())
                    <p role="alert" class="mt-3 text-sm font-medium text-rose-700">{{ $errors->first() }}</p>
                @endif
            </form>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="font-bold text-slate-900">Daftar Tiket</h2>
                    <span class="text-xs font-medium text-slate-500">{{ number_format($tickets->total()) }} tiket</span>
                </div>
                @if ($tickets->isEmpty())
                    <div class="flex flex-col items-center justify-center p-12 text-center">
                        <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-800">Tidak ada tiket ditemukan</h3>
                        <p class="mt-1 max-w-sm text-xs text-slate-400">Coba ubah kata kunci atau filter yang dipilih.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[980px] border-collapse text-left">
                            <thead>
                                <tr class="border-b border-slate-200 bg-[#f0f5fa] text-xs text-slate-800">
                                    <th scope="col" class="px-5 py-4 font-bold">Kode Tiket</th>
                                    <th scope="col" class="px-4 py-4 font-bold">Judul</th>
                                    <th scope="col" class="px-4 py-4 font-bold">Perangkat</th>
                                    <th scope="col" class="px-4 py-4 font-bold">Pelapor</th>
                                    <th scope="col" class="px-4 py-4 font-bold">Prioritas</th>
                                    <th scope="col" class="px-4 py-4 font-bold">Status</th>
                                    <th scope="col" class="px-4 py-4 font-bold">Tanggal</th>
                                    <th scope="col" class="px-5 py-4 text-right font-bold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @foreach ($tickets as $ticket)
                                    @if (!in_array($ticket->status, ['completed', 'failed', 'canceled']))
                                        <tr class="transition-colors hover:bg-slate-50/70">
                                            <td class="whitespace-nowrap px-5 py-4 font-bold text-slate-900">{{ $ticket->kode_ticket }}</td>
                                            <td class="max-w-[260px] px-4 py-4 text-slate-700">{{ $ticket->judul }}</td>
                                            <td class="px-4 py-4">
                                                <div class="font-semibold text-slate-800">{{ $ticket->device?->nama_device ?? 'Perangkat tidak tersedia' }}</div>
                                                <div class="mt-0.5 text-xs text-slate-500">{{ $ticket->device?->kode_device ?? '-' }}</div>
                                            </td>
                                            <td class="px-4 py-4 text-slate-700">{{ $ticket->reporter?->nama ?? '-' }}</td>
                                            <td class="whitespace-nowrap px-4 py-4 font-semibold {{ $priorityClasses[$ticket->prioritas] ?? 'text-slate-600' }}">
                                                {{ $priorityLabels[$ticket->prioritas] ?? $ticket->prioritas }}
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-4">
                                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$ticket->status] ?? 'bg-slate-100 text-slate-700' }}">
                                                    {{ $statusLabels[$ticket->status] ?? $ticket->status }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">{{ $ticket->tanggal?->format('d M Y, H:i') ?? '-' }}</td>
                                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#10254a] px-3 py-1.5 text-xs font-semibold text-[#10254a] transition-colors hover:bg-slate-50">
                                                    Detail
                                                </a>
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="border-t border-slate-200 px-4 py-4 sm:px-6">
                        {{ $tickets->links() }}
                    </div>
                @endif
            </div>
        </main>
    </div>

    {{-- ============ MODAL POP-UP TIKET DIBATALKAN ============ --}}
    <div x-show="canceledModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6"
         role="dialog"
         aria-modal="true"
         aria-labelledby="canceled-tickets-title">

        {{-- Backdrop --}}
        <div x-show="canceledModalOpen"
             x-transition.opacity
             @click="canceledModalOpen = false"
             class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

        {{-- Dialog --}}
        <div x-show="canceledModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative z-10 flex max-h-[88vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">

            {{-- Header Modal --}}
            <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h3 id="canceled-tickets-title" class="text-lg font-bold text-slate-900">Daftar Tiket Dibatalkan</h3>
                        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-bold text-rose-700">
                            {{ number_format(($canceledTickets ?? collect())->count()) }} tiket
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">Riwayat tiket laporan kerusakan yang dibatalkan beserta alasannya.</p>
                </div>

                <div class="flex items-center gap-2">
                    <input type="search"
                           x-model="canceledSearch"
                           placeholder="Cari kode, perangkat, pelapor..."
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700 focus:border-[#10254a] focus:bg-white focus:outline-none sm:w-56">
                    <button type="button"
                            @click="canceledModalOpen = false"
                            class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Tutup">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Body Tabel Tiket Dibatalkan --}}
            <div class="flex-1 overflow-y-auto">
                @if (($canceledTickets ?? collect())->isEmpty())
                    <div class="flex flex-col items-center justify-center p-12 text-center">
                        <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-slate-800">Belum ada tiket yang dibatalkan</p>
                        <p class="mt-1 text-xs text-slate-400">Semua tiket yang dibatalkan akan tampil di daftar ini.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[820px] border-collapse text-left">
                            <thead>
                                <tr class="border-b border-slate-200 bg-[#f0f5fa] text-xs text-slate-800">
                                    <th class="px-5 py-3.5 font-bold">Kode Tiket</th>
                                    <th class="px-4 py-3.5 font-bold">Perangkat &amp; Judul</th>
                                    <th class="px-4 py-3.5 font-bold">Pelapor</th>
                                    <th class="px-4 py-3.5 font-bold">Dibatalkan Oleh</th>
                                    <th class="px-4 py-3.5 font-bold">Alasan Pembatalan</th>
                                    <th class="px-4 py-3.5 font-bold">Tanggal</th>
                                    <th class="px-5 py-3.5 text-right font-bold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                                @foreach ($canceledTickets as $canceled)
                                    @php
                                        $searchIndex = strtolower(implode(' ', [
                                            $canceled->kode_ticket,
                                            $canceled->judul,
                                            $canceled->device?->nama_device,
                                            $canceled->device?->kode_device,
                                            $canceled->reporter?->nama,
                                            $canceled->technician?->nama,
                                            $canceled->catatan,
                                        ]));
                                    @endphp
                                    <tr x-show="!canceledSearch.trim() || @js($searchIndex).includes(canceledSearch.trim().toLowerCase())"
                                        class="transition-colors hover:bg-slate-50/80">
                                        <td class="whitespace-nowrap px-5 py-3.5 font-bold text-slate-900">
                                            {{ $canceled->kode_ticket }}
                                        </td>
                                        <td class="px-4 py-3.5">
                                            <div class="font-semibold text-slate-800">{{ $canceled->device?->nama_device ?? 'Perangkat tidak tersedia' }}</div>
                                            <div class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $canceled->judul }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                            {{ $canceled->reporter?->nama ?? '-' }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 font-medium text-slate-700">
                                            {{ $canceled->technician?->nama ?? 'Admin' }}
                                        </td>
                                        <td class="max-w-[240px] px-4 py-3.5 text-xs text-slate-600">
                                            <p class="line-clamp-2">{{ trim((string) $canceled->catatan) ?: 'Tidak ada alasan dicatat.' }}</p>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">
                                            {{ ($canceled->updated_at ?? $canceled->tanggal)?->format('d M Y, H:i') ?? '-' }}
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                            <a href="{{ route('admin.tickets.show', $canceled) }}"
                                               class="inline-flex items-center rounded-lg border border-[#10254a] px-3 py-1.5 text-xs font-semibold text-[#10254a] transition-colors hover:bg-slate-50">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Footer Modal --}}
            <div class="flex items-center justify-end border-t border-slate-100 bg-slate-50 px-5 py-3 sm:px-6">
                <button type="button"
                        @click="canceledModalOpen = false"
                        class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
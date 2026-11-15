@extends('layouts.index')

@section('content')
@php
    $adminName = $adminName ?? auth()->user()?->nama ?? 'Admin';

    // Path ikon (Heroicons outline)
    $ic = [
        'monitor' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
        'users'   => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
        'ticket'  => 'M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z',
        'clock'   => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'wrench'  => 'M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6.6 6.6 0 017.94-7.94l-3.76 3.76z',
        'plus'    => 'M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z',
        'userAdd' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
        'arrow'   => 'M14 5l7 7m0 0l-7 7m7-7H3',
        'eye'     => 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
    ];

    // Kartu statistik dari Database
    $stats = [
        ['Total Perangkat',   $totalPerangkat ?? 0, 'Seluruh perangkat terdaftar',  'monitor'],
        ['Total User',        $totalUser ?? 0,      'Jumlah user terdaftar',        'users'],
        ['Total Tiket',       $totalTiket ?? 0,     'Seluruh tiket masuk',          'ticket'],
        ['Tiket Menunggu',    $tiketPending ?? 0,   'Menunggu konfirmasi / proses', 'clock'],
        ['Sedang Diperbaiki', $tiketProses ?? 0,    'Tiket dalam proses perbaikan', 'wrench'],
    ];

    // Donut kondisi perangkat dari Database (warna kontras tinggi)
    $kondisi = [
        ['label' => 'Baik',      'value' => $kondisiBaik ?? 0,      'color' => '#10b981'],
        ['label' => 'Perbaikan', 'value' => $kondisiPerbaikan ?? 0, 'color' => '#f59e0b'],
        ['label' => 'Rusak',     'value' => $kondisiRusak ?? 0,     'color' => '#e11d48'],
    ];
    $kondisiTotal = collect($kondisi)->sum('value');
    $circ = 2 * pi() * 40;

    // Statistik Tiket Bulanan dari Database
    $chartData = $monthlyChart ?? [];
    $chartMax = max(10, (int) ($chartMax ?? 10));
    $ySteps = [
        $chartMax,
        (int) round($chartMax * 0.8),
        (int) round($chartMax * 0.6),
        (int) round($chartMax * 0.4),
        (int) round($chartMax * 0.2),
        0,
    ];

    $akses = [
        ['Tambah Device', 'Daftarkan perangkat baru', 'plus',    route('admin.device.index')],
        ['Tambah User',   'Buat akun pengguna baru',   'userAdd', route('admin.users.index')],
        ['Kelola Ticket', 'Periksa laporan kerusakan', 'ticket',  route('admin.tickets.index')],
    ];

    // Mapping Label & Warna Status Sesuai Skema Database
    $statusLabels = [
        'open'      => 'Baru / Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'process'   => 'Dalam Pengerjaan',
        'completed' => 'Normal/Berhasil',
        'failed'    => 'Rusak',
        'canceled'  => 'Dibatalkan',
    ];

    $statusDot = [
        'open'      => ['text-sky-600',     'bg-sky-500'],
        'confirmed' => ['text-amber-600',   'bg-amber-500'],
        'process'   => ['text-indigo-600',  'bg-indigo-500'],
        'completed' => ['text-emerald-600', 'bg-emerald-500'],
        'failed'    => ['text-rose-600',    'bg-rose-500'],
        'canceled'  => ['text-slate-600',   'bg-slate-400'],
    ];

    $statusPill = [
        'completed' => 'bg-emerald-100 text-emerald-800',
        'failed'    => 'bg-rose-100 text-rose-800',
        'process'   => 'bg-indigo-100 text-indigo-800',
        'confirmed' => 'bg-amber-100 text-amber-800',
        'open'      => 'bg-sky-100 text-sky-800',
        'canceled'  => 'bg-slate-200 text-slate-700',
    ];

    $nf = fn ($n) => number_format((int) $n, 0, ',', '.');
@endphp

<div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false"
     class="flex h-screen overflow-hidden bg-[#fafafa] text-slate-800">

    {{-- Sidebar admin --}}
    <x-sidebar role="admin" active="dashboard" />

    <div class="flex min-w-0 flex-1 flex-col">
        <x-navbar :name="$adminName" role="Admin" />

        <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8">

            {{-- Judul --}}
            <div class="mb-5">
                <h1 class="text-2xl font-bold text-slate-900 md:text-3xl">Selamat Datang, {{ $adminName }}</h1>
                <p class="mt-1 text-sm text-slate-600 md:text-sm">Pantau dan kelola seluruh aktivitas perangkat serta penanganan kerusakan</p>
            </div>

            {{-- ============ KARTU STATISTIK ============ --}}
            <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                @foreach ($stats as $i => [$label, $count, $caption, $icon])
                    @php $dark = $i === 0; @endphp
                    <div class="rounded-lg p-4 shadow-sm {{ $dark ? 'bg-[#0b1b3a] text-white' : 'border border-slate-100 bg-white text-slate-900' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-sm {{ $dark ? 'text-slate-100' : 'text-slate-600' }}">{{ $label }}</p>
                                <h2 class="mt-1 text-2xl font-bold">{{ $nf($count) }}</h2>
                            </div>
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md {{ $dark ? 'bg-white text-[#0b1b3a]' : 'bg-slate-100 text-slate-600' }}">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ic[$icon] }}"/></svg>
                            </span>
                        </div>
                        <p class="mt-3 text-[11px] {{ $dark ? 'text-slate-200' : 'text-slate-500' }}">{{ $caption }}</p>
                    </div>
                @endforeach
            </div>

            {{-- ============ GRAFIK & AKSES CEPAT ============ --}}
            <div class="mb-6 grid grid-cols-1 gap-4 lg:grid-cols-3">

                {{-- Kondisi Perangkat (donut) --}}
                <section class="rounded-lg border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-slate-900">Kondisi Perangkat</h2>
                    </div>

                    <div class="mt-3 flex justify-center">
                        <svg viewBox="0 0 100 100" class="h-40 w-40" role="img" aria-label="Diagram kondisi perangkat">
                            {{-- Garis outline tipis luar & dalam donut --}}
                            <circle cx="50" cy="50" r="47.2" fill="none" stroke="#e2e8f0" stroke-width="0.6"/>
                            <circle cx="50" cy="50" r="32.8" fill="none" stroke="#e2e8f0" stroke-width="0.6"/>

                            @php
                                $acc = 0;
                                $activeSegments = collect($kondisi)->filter(fn ($k) => $k['value'] > 0)->count();
                                $gap = $activeSegments > 1 ? 1.5 : 0;
                            @endphp
                            @if($kondisiTotal > 0)
                                @foreach ($kondisi as $k)
                                    @php $len = ($k['value'] / $kondisiTotal) * $circ; @endphp
                                    @if ($len > 0)
                                        @php $drawLen = max(0.5, $len - $gap); @endphp
                                        <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $k['color'] }}" stroke-width="14"
                                                stroke-dasharray="{{ round($drawLen, 2) }} {{ round($circ - $drawLen, 2) }}"
                                                stroke-dashoffset="{{ round(-$acc, 2) }}"
                                                transform="rotate(-90 50 50)"/>
                                        @php $acc += $len; @endphp
                                    @endif
                                @endforeach
                            @else
                                <circle cx="50" cy="50" r="40" fill="none" stroke="#cbd5e1" stroke-width="14"/>
                            @endif
                            <text x="50" y="51" text-anchor="middle" font-size="12" font-weight="700" fill="#0f172a">{{ $nf($kondisiTotal) }}</text>
                            <text x="50" y="61" text-anchor="middle" font-size="5.2" font-weight="500" fill="#64748b">Total perangkat</text>
                        </svg>
                    </div>

                    <div class="mt-3 flex items-start justify-between gap-2 border-t border-slate-100 pt-3">
                        @foreach ($kondisi as $k)
                            <div class="text-xs text-slate-600">
                                <div class="flex items-center gap-1.5 font-medium">
                                    <span class="h-3 w-3 rounded-full ring-1 ring-black/10" style="background: {{ $k['color'] }}"></span>
                                    {{ $k['label'] }}
                                </div>
                                <p class="mt-1 pl-[18px] text-sm font-bold text-slate-900">{{ $nf($k['value']) }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Statistik Tiket Bulanan (bar dari Database) --}}
                <section class="flex flex-col justify-between rounded-lg border border-slate-100 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">Statistik Tiket Bulanan</h2>
                        <div class="flex items-center gap-3 text-[11px] font-medium text-slate-600">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-xs border border-sky-400 bg-sky-300"></span> Masuk
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-xs bg-[#10254a]"></span> Selesai
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 flex gap-3">
                        {{-- Label Sumbu Y --}}
                        <div class="flex h-44 flex-col justify-between text-[11px] font-medium leading-none text-slate-500">
                            @foreach ($ySteps as $y)
                                <span class="text-right">{{ $nf($y) }}</span>
                            @endforeach
                        </div>

                        <div class="flex-1">
                            {{-- Area Plot + Gridlines Tipis --}}
                            <div class="relative flex h-44 items-end justify-between border-b border-l border-slate-300 px-2">
                                {{-- Garis Horizontal Tipis --}}
                                <div class="pointer-events-none absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                                    @foreach ($ySteps as $stepIdx => $y)
                                        @if ($stepIdx < count($ySteps) - 1)
                                            <div class="w-full border-t border-dashed border-slate-200/80"></div>
                                        @else
                                            <div class="w-full"></div>
                                        @endif
                                    @endforeach
                                </div>

                                @foreach ($chartData as $item)
                                    @php
                                        $totalPct = min(100, round(($item['total'] / $chartMax) * 100, 2));
                                        $selesaiPct = min(100, round(($item['selesai'] / $chartMax) * 100, 2));
                                    @endphp
                                    <div class="group relative z-10 flex h-full w-7 items-end justify-center"
                                         title="{{ $item['label'] }}: {{ $item['selesai'] }} selesai dari {{ $item['total'] }} tiket">
                                        {{-- Batang Total Masuk --}}
                                        <div class="w-full rounded-t-sm border-x border-t border-sky-400/70 bg-sky-300/85 transition-all duration-300 group-hover:bg-sky-400"
                                             style="height: {{ $totalPct }}%"></div>
                                        {{-- Batang Selesai --}}
                                        <div class="absolute bottom-0 left-1/2 w-3.5 -translate-x-1/2 rounded-t-sm bg-[#10254a] shadow-xs transition-all duration-300 group-hover:bg-[#0b1b3a]"
                                             style="height: {{ $selesaiPct }}%"></div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Label Sumbu X (Bulan) --}}
                            <div class="mt-2 flex justify-between px-2 text-xs font-medium text-slate-700">
                                @foreach ($chartData as $item)
                                    <span class="w-7 text-center">{{ $item['label'] }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Akses Cepat --}}
                <section class="rounded-lg border border-slate-100 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Akses Cepat</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Akses cepat ke fitur utama pengelolaan sistem.</p>
                    <div class="mt-4 space-y-2.5">
                        @foreach ($akses as [$judul, $desc, $icon, $href])
                            <a href="{{ $href }}" class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 transition-colors hover:bg-slate-50">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-[#10254a] text-white">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ic[$icon] }}"/></svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-semibold text-slate-900">{{ $judul }}</span>
                                    <span class="block truncate text-[11px] text-slate-500">{{ $desc }}</span>
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ic['arrow'] }}"/></svg>
                            </a>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- ============ TIKET TERBARU ============ --}}
            <section class="mb-6 rounded-lg bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">Tiket Terbaru</h2>
                        <p class="mt-1 text-sm text-slate-500">Menampilkan laporan kerusakan aktif yang baru masuk maupun sedang ditangani.</p>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="bg-[#f1f5f9] text-sm font-semibold text-slate-900">
                            <tr>
                                <th class="px-6 py-3.5">ID Tiket</th>
                                <th class="px-6 py-3.5">Perangkat</th>
                                <th class="px-6 py-3.5">Pelapor</th>
                                <th class="px-6 py-3.5">Status</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-slate-800">
                            @forelse ($tiketBaru ?? [] as $t)
                                @php $st = strtolower((string) $t->status); @endphp
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-6 py-4 font-mono font-semibold text-slate-900">{{ $t->kode_ticket ?? '#TC-00'.$t->id }}</td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-900">{{ $t->device?->nama_device ?? 'Perangkat tidak tersedia' }}</div>
                                        <div class="text-xs text-slate-500">{{ $t->judul }}</div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4">{{ $t->reporter?->nama ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <span class="inline-flex items-center gap-2 text-xs font-semibold {{ $statusDot[$st][0] ?? 'text-slate-600' }}">
                                            <span class="h-2 w-2 rounded-full {{ $statusDot[$st][1] ?? 'bg-slate-400' }}"></span>
                                            {{ $statusLabels[$st] ?? ucfirst($st) }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <a href="{{ route('admin.tickets.show', $t) }}"
                                           class="inline-flex items-center gap-1.5 rounded-lg border border-[#10254a] px-3 py-1.5 text-xs font-semibold text-[#10254a] transition-colors hover:bg-slate-50">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-400">Belum ada tiket aktif masuk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6 flex justify-end">
                    <a href="{{ route('admin.tickets.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#10254a] px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-[#0b1b3a]">
                        Lihat Semuanya
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $ic['arrow'] }}"/></svg>
                    </a>
                </div>
            </section>

            {{-- ============ RIWAYAT KERUSAKAN ============ --}}
            <section class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-xl font-semibold text-slate-900">Riwayat Kerusakan</h2>
                        <p class="mt-1 text-sm text-slate-500">Daftar laporan kerusakan perangkat terbaru yang telah selesai ditangani</p>
                    </div>
                    <a href="{{ route('admin.history.index') }}" class="text-xs font-semibold text-[#10254a] hover:underline">
                        Lihat Riwayat Lengkap &rarr;
                    </a>
                </div>

                <div class="mt-5 overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="bg-[#f1f5f9] text-sm font-semibold text-slate-900">
                            <tr>
                                <th class="px-5 py-3.5">No</th>
                                <th class="px-5 py-3.5">ID Tiket</th>
                                <th class="px-5 py-3.5">Tanggal Laporan</th>
                                <th class="px-5 py-3.5">Perangkat</th>
                                <th class="px-5 py-3.5">Subjek</th>
                                <th class="px-5 py-3.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 text-slate-800">
                            @forelse ($riwayat ?? [] as $n => $r)
                                @php
                                    $st = strtolower((string) $r->status);
                                    $reportDate = $r->tanggal ?? $r->created_at;
                                @endphp
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="px-5 py-4">{{ $n + 1 }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 font-mono font-semibold text-blue-600">
                                        <a href="{{ route('admin.tickets.show', $r) }}" class="hover:underline">
                                            {{ $r->kode_ticket ?? '#TC-00'.$r->id }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4">{{ $reportDate?->translatedFormat('d M Y, H:i') ?? '-' }}</td>
                                    <td class="px-5 py-4">{{ $r->device?->nama_device ?? '-' }}</td>
                                    <td class="px-5 py-4">{{ $r->judul ?? '-' }}</td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-block min-w-[7.5rem] rounded-md px-3 py-1.5 text-xs font-semibold {{ $statusPill[$st] ?? 'bg-slate-200 text-slate-700' }}">
                                            {{ $statusLabels[$st] ?? ucfirst($st) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-slate-400">Belum ada riwayat kerusakan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </div>
</div>
@endsection
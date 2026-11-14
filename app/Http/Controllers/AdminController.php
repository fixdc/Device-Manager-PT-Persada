<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        // 1. Kartu Statistik Utama
        $totalPerangkat = Device::query()->count();
        $totalUser = User::query()->where('role', 'user')->count();

        $ticketStatusCounts = Ticket::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalTiket = (int) $ticketStatusCounts->sum();
        $tiketPending = (int) ($ticketStatusCounts->get('open', 0) + $ticketStatusCounts->get('confirmed', 0));
        $tiketProses = (int) $ticketStatusCounts->get('process', 0);

        // 2. Diagram Donut Kondisi Perangkat
        $deviceStatusCounts = Device::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $kondisiBaik = (int) $deviceStatusCounts->get('aktif', 0);
        $kondisiPerbaikan = (int) $deviceStatusCounts->get('perbaikan', 0);
        $kondisiRusak = (int) $deviceStatusCounts->get('rusak', 0);

        // 3. Statistik Tiket Bulanan (6 Bulan Terakhir dari Database)
        $months = collect(range(5, 0))->map(fn (int $ago) => Carbon::now()->subMonths($ago)->startOfMonth());
        $startDate = $months->first();

        $monthlyTickets = Ticket::query()
            ->where(function ($query) use ($startDate): void {
                $query->where('tanggal', '>=', $startDate)
                    ->orWhere(function ($q) use ($startDate): void {
                        $q->whereNull('tanggal')->where('created_at', '>=', $startDate);
                    });
            })
            ->get(['status', 'tanggal', 'created_at']);

        $monthlyChart = $months->map(function (Carbon $month) use ($monthlyTickets): array {
            $ym = $month->format('Y-m');

            $ticketsInMonth = $monthlyTickets->filter(function (Ticket $ticket) use ($ym): bool {
                $date = $ticket->tanggal ?? $ticket->created_at;

                return $date !== null && $date->format('Y-m') === $ym;
            });

            $total = $ticketsInMonth->count();
            $selesai = $ticketsInMonth->where('status', 'completed')->count();

            return [
                'label' => $month->translatedFormat('M'),
                'total' => $total,
                'selesai' => $selesai,
            ];
        })->values()->all();

        $maxMonthlyTotal = collect($monthlyChart)->max('total') ?? 0;
        $chartMax = max(10, (int) (ceil($maxMonthlyTotal / 10) * 10));

        // 4. Tabel Tiket Terbaru (5 Tiket Aktif Terbaru)
        $tiketBaru = Ticket::query()
            ->with(['device', 'reporter'])
            ->whereIn('status', ['open', 'confirmed', 'process'])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        // 5. Tabel Riwayat Kerusakan (5 Riwayat Selesai / Rusak Terbaru)
        $riwayat = Ticket::query()
            ->with(['device', 'repairHistory'])
            ->whereIn('status', ['completed', 'failed'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admins.dashboard', [
            'adminName' => $request->user()?->nama ?? 'Admin',
            'totalPerangkat' => $totalPerangkat,
            'totalUser' => $totalUser,
            'totalTiket' => $totalTiket,
            'tiketPending' => $tiketPending,
            'tiketProses' => $tiketProses,
            'kondisiBaik' => $kondisiBaik,
            'kondisiPerbaikan' => $kondisiPerbaikan,
            'kondisiRusak' => $kondisiRusak,
            'monthlyChart' => $monthlyChart,
            'chartMax' => $chartMax,
            'tiketBaru' => $tiketBaru,
            'riwayat' => $riwayat,
        ]);
    }
}
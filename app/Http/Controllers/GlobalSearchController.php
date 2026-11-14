<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class GlobalSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));

        if ($user === null || $user->role !== 'admin' || mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $term = '%' . $q . '%';
        $results = [];

        // 1. Cari di Devices (nama_device, kode_device, dan kolom tambahan jika ada)
        $deviceColumns = ['nama_device', 'kode_device'];
        foreach (['nomor_seri', 'serial_number', 'merek', 'model'] as $col) {
            if (Schema::hasColumn('devices', $col)) {
                $deviceColumns[] = $col;
            }
        }

        $devices = Device::query()
            ->with(['category', 'user'])
            ->where(function ($query) use ($deviceColumns, $term) {
                foreach ($deviceColumns as $index => $column) {
                    if ($index === 0) {
                        $query->where($column, 'like', $term);
                    } else {
                        $query->orWhere($column, 'like', $term);
                    }
                }
            })
            ->limit(5)
            ->get();

        $deviceIndexUrl = Route::has('admin.device.index')
            ? route('admin.device.index')
            : (Route::has('admin.devices.index') ? route('admin.devices.index') : url('/admin/device'));

        foreach ($devices as $device) {
            $results[] = [
                'type' => 'Device',
                'badge' => 'Found ' . $device->nama_device . ' on Device',
                'title' => $device->nama_device . ' (' . $device->kode_device . ')',
                'subtitle' => ($device->category?->nama ?? 'Tanpa Kategori')
                    . ($device->user ? ' · Pemegang: ' . $device->user->nama : ''),
                'url' => $deviceIndexUrl . '?search=' . urlencode($device->kode_device),
            ];
        }

        // 2. Cari di Tickets (kode_ticket, judul, deskripsi)
        $tickets = Ticket::query()
            ->with(['device', 'reporter'])
            ->where(function ($query) use ($term) {
                $query->where('kode_ticket', 'like', $term)
                    ->orWhere('judul', 'like', $term)
                    ->orWhere('deskripsi', 'like', $term);
            })
            ->limit(5)
            ->get();

        foreach ($tickets as $ticket) {
            $results[] = [
                'type' => 'Ticket',
                'badge' => 'Found ' . $ticket->kode_ticket . ' on Ticket',
                'title' => $ticket->kode_ticket . ' — ' . $ticket->judul,
                'subtitle' => ($ticket->device?->nama_device ?? 'Perangkat')
                    . ($ticket->reporter ? ' · Pelapor: ' . $ticket->reporter->nama : ''),
                'url' => route('admin.tickets.show', $ticket->id),
            ];
        }

        // 3. Cari di Users (nama, email)
        $users = User::query()
            ->with('department')
            ->where(function ($query) use ($term) {
                $query->where('nama', 'like', $term)
                    ->orWhere('email', 'like', $term);
            })
            ->limit(5)
            ->get();

        $userIndexUrl = Route::has('admin.users.index')
            ? route('admin.users.index')
            : (Route::has('admin.user.index') ? route('admin.user.index') : url('/admin/user'));

        foreach ($users as $foundUser) {
            $results[] = [
                'type' => 'User',
                'badge' => 'Found ' . $foundUser->nama . ' on User',
                'title' => $foundUser->nama,
                'subtitle' => $foundUser->email . ' · Role: ' . ucfirst($foundUser->role),
                'url' => $userIndexUrl . '?search=' . urlencode($foundUser->nama),
            ];
        }

        return response()->json([
            'results' => $results,
        ]);
    }
}
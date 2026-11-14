<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\RepairHistory;
use App\Models\Ticket;
use App\Models\TicketImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AdminTicketController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'priority' => ['nullable', 'in:rendah,sedang,tinggi'],
            'sort' => ['nullable', 'in:newest,oldest'],
        ]);

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'date_from' => $validated['date_from'] ?? '',
            'date_to' => $validated['date_to'] ?? '',
            'priority' => $validated['priority'] ?? '',
            'sort' => $validated['sort'] ?? 'newest',
        ];

        $statusCounts = Ticket::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'total' => (int) $statusCounts->sum(),
            'new' => (int) $statusCounts->get('open', 0),
            'in_process' => (int) $statusCounts->get('process', 0),
            'waiting' => (int) $statusCounts->get('confirmed', 0),
            'completed' => (int) $statusCounts->get('completed', 0),
            'canceled' => (int) $statusCounts->get('canceled', 0),
        ];

        $ticketQuery = Ticket::query()
            ->with(['device', 'reporter', 'technician'])
            ->whereNotIn('status', ['completed', 'failed', 'canceled']);

        if ($filters['search'] !== '') {
            $searchTerm = '%'.$filters['search'].'%';
            $ticketQuery->where(function (Builder $query) use ($searchTerm): void {
                $query->where('kode_ticket', 'like', $searchTerm)
                    ->orWhere('judul', 'like', $searchTerm)
                    ->orWhereHas('device', function (Builder $deviceQuery) use ($searchTerm): void {
                        $deviceQuery->where('nama_device', 'like', $searchTerm)
                            ->orWhere('kode_device', 'like', $searchTerm);
                    })
                    ->orWhereHas('reporter', function (Builder $reporterQuery) use ($searchTerm): void {
                        $reporterQuery->where('nama', 'like', $searchTerm)
                            ->orWhere('email', 'like', $searchTerm);
                    });
            });
        }

        if ($filters['date_from'] !== '') {
            $ticketQuery->whereDate('tanggal', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $ticketQuery->whereDate('tanggal', '<=', $filters['date_to']);
        }

        if ($filters['priority'] !== '') {
            $ticketQuery->where('prioritas', $filters['priority']);
        }

        if ($filters['sort'] === 'oldest') {
            $ticketQuery->orderBy('tanggal')->orderBy('id');
        } else {
            $ticketQuery->orderByDesc('tanggal')->orderByDesc('id');
        }

        $tickets = $ticketQuery
            ->paginate(10)
            ->withQueryString();

        // Daftar tiket yang dibatalkan untuk ditampilkan di pop-up
        $canceledTickets = Ticket::query()
            ->with(['device', 'reporter', 'technician'])
            ->where('status', 'canceled')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('admins.ticket', [
            'tickets' => $tickets,
            'stats' => $stats,
            'filters' => $filters,
            'canceledTickets' => $canceledTickets,
        ]);
    }

    public function create(): View
    {
        $devices = Device::query()
            ->with(['category', 'department'])
            ->orderBy('nama_device')
            ->get(['id', 'kode_device', 'nama_device', 'id_kategori', 'id_departemen', 'status']);

        return view('admins.create-ticket', [
            'devices' => $devices,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'device_id' => [
                'required',
                'integer',
                Rule::exists('devices', 'id'),
            ],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'urgency' => ['required', 'in:Rendah,Sedang,Mendesak'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $photo = $request->file('photo');
        $imageFilename = $photo === null
            ? null
            : Str::uuid()->toString().'.'.$photo->extension();
        $imagePath = $imageFilename === null
            ? null
            : 'ticket-images/'.$imageFilename;

        $adminId = Auth::id();

        try {
            $ticket = DB::transaction(function () use ($validated, $photo, $imageFilename, $imagePath, $adminId): Ticket {
                $ticket = Ticket::query()->create([
                    'kode_ticket' => $this->generateTicketCode(),
                    'id_device' => $validated['device_id'],
                    'id_user' => $adminId,
                    'id_teknisi' => $adminId,
                    'status' => 'confirmed',
                    'judul' => $validated['title'],
                    'deskripsi' => $validated['description'],
                    'prioritas' => [
                        'Rendah' => 'rendah',
                        'Sedang' => 'sedang',
                        'Mendesak' => 'tinggi',
                    ][$validated['urgency']],
                    'tanggal' => now(),
                ]);

                Device::query()
                    ->where('id', $validated['device_id'])
                    ->update(['status' => 'perbaikan']);

                if ($photo !== null && $imageFilename !== null && $imagePath !== null) {
                    $storedPath = Storage::disk('public')->putFileAs(
                        'ticket-images',
                        $photo,
                        $imageFilename,
                    );

                    if (! is_string($storedPath)) {
                        throw new RuntimeException('Foto tiket gagal disimpan.');
                    }

                    $ticket->images()->create([
                        'path' => $storedPath,
                    ]);
                }

                return $ticket;
            });
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                try {
                    Storage::disk('public')->delete($imagePath);
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }

        $message = 'Tiket berhasil dibuat.';
        $redirect = route('admin.tickets.index');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'ticket' => [
                    'id' => $ticket->getKey(),
                    'kode_ticket' => $ticket->kode_ticket,
                ],
                'redirect' => $redirect,
            ], 201);
        }

        return redirect()->to($redirect)->with('success', $message);
    }

    public function show(int $ticket): View
    {
        $ticket = Ticket::query()
            ->with([
                'device.category',
                'device.department',
                'reporter.department',
                'technician',
                'images',
                'repairHistory',
            ])
            ->findOrFail($ticket);

        $photos = $ticket->images->map(
            fn (TicketImage $image): array => [
                'id' => $image->id,
                'url' => asset('storage/' . ltrim(preg_replace('#^(public/|storage/)#', '', (string) $image->path), '/')),
            ]
        );

        return view('admins.detail-ticket', [
            'ticket' => $ticket,
            'photos' => $photos,
            'availableStatuses' => $this->availableStatuses($ticket),
        ]);
    }

    public function update(Request $request, int $ticket): RedirectResponse
    {
        $ticket = Ticket::query()
            ->with(['device', 'repairHistory'])
            ->findOrFail($ticket);

        if ($this->isFinalStatus($ticket->status)) {
            return back()->withErrors([
                'status' => 'Tiket dengan status final tidak dapat diperbarui kembali.',
            ]);
        }

        $allowedStatuses = array_keys($this->availableStatuses($ticket));
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', $allowedStatuses)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $newStatus = $validated['status'];
        $catatan = isset($validated['catatan']) ? trim($validated['catatan']) : null;

        if ($this->isFinalStatus($newStatus) && ($catatan === null || $catatan === '')) {
            return back()
                ->withInput()
                ->withErrors([
                    'catatan' => $newStatus === 'canceled'
                        ? 'Alasan pembatalan wajib diisi untuk diinformasikan ke pelapor.'
                        : 'Catatan wajib diisi untuk status akhir tiket.',
                ]);
        }

        DB::transaction(function () use ($ticket, $newStatus, $catatan): void {
            $updateData = [
                'status' => $newStatus,
            ];

            if ($ticket->id_teknisi === null && in_array($newStatus, ['confirmed', 'process', 'completed', 'failed', 'canceled'], true)) {
                $updateData['id_teknisi'] = Auth::id();
            }

            if ($catatan !== null && $catatan !== '') {
                $updateData['catatan'] = $catatan;
            }

            $ticket->update($updateData);

            if (in_array($newStatus, ['completed', 'failed'], true)) {
                RepairHistory::query()->updateOrCreate(
                    ['id_ticket' => $ticket->id],
                    [
                        'tindakan' => $catatan,
                        'tanggal_selesai' => now(),
                    ]
                );
            }

            if ($ticket->device !== null) {
                $hasOngoingTickets = Ticket::query()
                    ->where('id_device', $ticket->device->id)
                    ->where('id', '!=', $ticket->id)
                    ->whereIn('status', ['open', 'confirmed', 'process'])
                    ->exists();

                if ($hasOngoingTickets || in_array($newStatus, ['open', 'confirmed', 'process'], true)) {
                    $deviceStatus = 'perbaikan';
                } elseif ($newStatus === 'failed') {
                    $deviceStatus = 'rusak';
                } else {
                    $deviceStatus = 'aktif';
                }

                $ticket->device->update([
                    'status' => $deviceStatus,
                ]);
            }
        });

        return redirect()
            ->route('admin.tickets.show', $ticket->id)
            ->with('success', 'Status tiket berhasil diperbarui.');
    }

    public function history(): View
    {
        $priorityLabels = [
            'rendah' => 'Rendah',
            'sedang' => 'Sedang',
            'tinggi' => 'Mendesak',
        ];

        $tickets = Ticket::query()
            ->with([
                'device.department',
                'reporter.department',
                'technician',
                'repairHistory',
            ])
            ->whereIn('status', ['completed', 'failed'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $records = $tickets->map(function (Ticket $ticket) use ($priorityLabels): array {
            $finishedDate = $ticket->repairHistory?->tanggal_selesai ?? $ticket->updated_at ?? $ticket->tanggal;
            $createdDate = $ticket->tanggal ?? $ticket->created_at ?? $finishedDate;

            $locationParts = array_filter([
                $ticket->device?->department?->nama,
                $ticket->device?->department?->lantai ? 'Lantai '.$ticket->device->department->lantai : null,
            ]);

            return [
                'id' => $ticket->kode_ticket,
                'ticketId' => $ticket->id,
                'date' => $createdDate?->toIso8601String() ?? now()->toIso8601String(),
                'finishedAt' => $finishedDate?->toIso8601String(),
                'device' => $ticket->device?->nama_device ?? 'Perangkat tidak tersedia',
                'deviceCode' => $ticket->device?->kode_device ?? '-',
                'location' => ! empty($locationParts) ? implode(' - ', $locationParts) : 'Lokasi tidak tersedia',
                'subject' => $ticket->judul,
                'complaint' => $ticket->deskripsi ?: '-',
                'handling' => $ticket->repairHistory?->tindakan ?: ($ticket->catatan ?: 'Belum ada catatan penanganan.'),
                'status' => $ticket->status === 'failed' ? 'Rusak' : 'Normal/Berhasil',
                'priority' => $priorityLabels[$ticket->prioritas] ?? ucfirst((string) $ticket->prioritas),
                'reporter' => $ticket->reporter?->nama ?? '-',
                'division' => $ticket->reporter?->department?->nama ?? 'Divisi tidak tersedia',
                'technician' => $ticket->technician?->nama,
            ];
        })->values()->all();

        return view('admins.history', [
            'records' => $records,
        ]);
    }

    private function generateTicketCode(): string
    {
        $maxNumber = Ticket::query()
            ->where('kode_ticket', 'like', 'TCK-%')
            ->lockForUpdate()
            ->pluck('kode_ticket')
            ->map(function (string $code): int {
                if (preg_match('/^TCK-(\d+)$/', $code, $matches) === 1) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max() ?? 0;

        $nextNumber = max($maxNumber, (int) (Ticket::query()->max('id') ?? 0)) + 1;

        return 'TCK-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    private function isFinalStatus(string $status): bool
    {
        return in_array($status, ['completed', 'failed', 'canceled'], true);
    }

    /**
     * @return array<string, string>
     */
    private function availableStatuses(Ticket $ticket): array
    {
        return match ($ticket->status) {
            'open' => [
                'open' => 'Baru / Menunggu',
                'confirmed' => 'Dikonfirmasi',
                'canceled' => 'Dibatalkan',
            ],
            'confirmed' => [
                'confirmed' => 'Dikonfirmasi',
                'process' => 'Dalam Pengerjaan',
                'canceled' => 'Dibatalkan',
            ],
            'process' => [
                'process' => 'Dalam Pengerjaan',
                'completed' => 'Normal/Berhasil',
                'failed' => 'Rusak',
                'canceled' => 'Dibatalkan',
            ],
            default => [
                $ticket->status => $ticket->status,
            ],
        };
    }
}
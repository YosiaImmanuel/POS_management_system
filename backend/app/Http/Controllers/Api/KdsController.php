<?php

namespace App\Http\Controllers\Api;

use App\Events\KdsTicketStatusChanged;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\KitchenStation;
use App\Models\KdsTicket;
use App\Services\KdsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class KdsController extends Controller
{
    public function __construct(
        private KdsService $kds,
    ) {}

    public function stations(Request $request): JsonResponse
    {
        $outletId = $this->resolveOutletId($request);

        $stations = KitchenStation::where('outlet_id', $outletId)
            ->with('categories:id,name', 'outlet:id,name')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $stations, 'outlet_id' => $outletId]);
    }

    public function storeStation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id'      => 'nullable|integer',
            'name'           => 'required|string|max:100',
            'printer_ip'     => 'nullable|string|max:50',
            'is_kds_enabled' => 'nullable|boolean',
            'category_ids'   => 'nullable|array',
            'category_ids.*' => ['integer', $this->orgExists('categories')],
        ]);

        // Stasiun harus menempel ke outlet yang dipilih admin, bukan ke outlet
        // aktif yang kebetulan sedang dipakai (dulu selalu current_outlet_id
        // sehingga stasiun Depok bisa tidak sengaja tersimpan ke Bandung).
        $station = KitchenStation::create([
            'outlet_id'      => $this->resolveOutletId($request),
            'name'           => $validated['name'],
            'printer_ip'     => $validated['printer_ip'] ?? null,
            'is_kds_enabled' => $validated['is_kds_enabled'] ?? true,
        ]);

        $this->syncCategories($station, $validated['category_ids'] ?? []);

        return response()->json(['data' => $station->fresh('categories'), 'message' => 'Stasiun dapur berhasil dibuat.'], 201);
    }

    public function updateStation(Request $request, int $id): JsonResponse
    {
        $station = $this->findStation($id);

        $validated = $request->validate([
            'name'           => 'nullable|string|max:100',
            'printer_ip'     => 'nullable|string|max:50',
            'is_kds_enabled' => 'nullable|boolean',
            'category_ids'   => 'nullable|array',
            'category_ids.*' => ['integer', $this->orgExists('categories')],
        ]);

        $station->update(collect($validated)->except('category_ids')->toArray());

        if (array_key_exists('category_ids', $validated)) {
            $this->syncCategories($station, $validated['category_ids']);
        }

        return response()->json(['data' => $station->fresh('categories'), 'message' => 'Stasiun dapur diperbarui.']);
    }

    public function destroyStation(int $id): JsonResponse
    {
        $station = $this->findStation($id);

        // Lepas relasi routing kategori, lalu hapus stasiun.
        // Tiket KDS yang sudah terbit tidak ikut terhapus (riwayat dapur tetap utuh).
        $station->categories()->detach();
        $station->delete();

        return response()->json(['message' => 'Stasiun dapur dihapus.']);
    }

    /**
     * Semua tiket gabungan seluruh stasiun KDS aktif pada outlet user yang login.
     * Dipakai layar KDS tunggal (/kds) — kitchen staff hanya melihat outlet-nya sendiri.
     */
    public function allTickets(): JsonResponse
    {
        $stations = KitchenStation::where('outlet_id', Auth::user()->current_outlet_id)
            ->where('is_kds_enabled', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $stationIds = $stations->pluck('id');

        $tickets = KdsTicket::whereIn('kitchen_station_id', $stationIds)
            ->where(function ($q) {
                $q->whereIn('status', ['PENDING', 'PREPARING', 'READY'])
                    ->orWhere(fn ($served) => $served->where('status', 'SERVED')->whereDate('completed_at', today()));
            })
            ->with([
                'items.orderItem.product',
                'items.orderItem.variant',
                'items.orderItem.modifiers',
                'order',
                'station:id,name',
            ])
            ->oldest()
            ->get();

        $counts = $tickets->groupBy('status')->map->count();

        return response()->json([
            'stations' => $stations,
            'counts'   => [
                'new'     => $counts->get('PENDING', 0),
                'process' => $counts->get('PREPARING', 0),
                'ready'   => $counts->get('READY', 0),
                'done'    => $counts->get('SERVED', 0),
                'all'     => $tickets->count(),
            ],
            'data' => $tickets,
        ]);
    }

    public function tickets(Request $request, int $stationId): JsonResponse
    {
        $station = $this->findStation($stationId);

        $query = KdsTicket::where('kitchen_station_id', $station->id)
            ->whereIn('status', ['PENDING', 'PREPARING', 'READY', 'SERVED'])
            ->with([
                'items.orderItem.product',
                'items.orderItem.variant',
                'items.orderItem.modifiers',
                'order',
            ])
            ->oldest();

        // Riwayat SERVED dipangkas: hanya tiket selesai hari ini yang ikut tampil
        // di tab "Done" agar payload tetap ringan di layar dapur.
        $includeServed = filter_var($request->query('include_served', '1'), FILTER_VALIDATE_BOOLEAN);

        if ($includeServed) {
            $query->where(function ($q) {
                $q->whereIn('status', ['PENDING', 'PREPARING', 'READY'])
                    ->orWhere(fn ($served) => $served->where('status', 'SERVED')->whereDate('completed_at', today()));
            });
        } else {
            $query->whereIn('status', ['PENDING', 'PREPARING', 'READY']);
        }

        $tickets = $query->get();

        $counts = $tickets->groupBy('status')->map->count();

        return response()->json([
            'station' => ['id' => $station->id, 'name' => $station->name],
            'counts'  => [
                'new'     => $counts->get('PENDING', 0),
                'process' => $counts->get('PREPARING', 0),
                'ready'   => $counts->get('READY', 0),
                'done'    => $counts->get('SERVED', 0),
                'all'     => $tickets->count(),
            ],
            'data' => $tickets,
        ]);
    }

    public function updateTicketStatus(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status'   => 'required|in:PREPARING,READY,SERVED',
            'priority' => 'nullable|in:NORMAL,RUSH',
        ]);

        $ticket = KdsTicket::whereHas(
            'station',
            fn ($q) => $q->where('outlet_id', Auth::user()->current_outlet_id)
        )->findOrFail($id);

        $ticket = $this->kds->advanceTicket($ticket, $validated['status']);

        if (isset($validated['priority'])) {
            $ticket->update(['priority' => $validated['priority']]);
        }

        $this->broadcast(new KdsTicketStatusChanged($ticket));

        return response()->json(['data' => $ticket, 'message' => 'Status tiket diperbarui.']);
    }

    /**
     * Outlet yang dipakai untuk operasi stasiun: eksplisit dari request
     * (outlet_id) atau outlet aktif user, selalu divalidasi ke hak akses.
     */
    private function resolveOutletId(Request $request): int
    {
        $requested = $request->input('outlet_id') ?? $request->query('outlet_id');
        $outletId = $requested !== null ? (int) $requested : (int) Auth::user()->current_outlet_id;

        if (! $outletId || ! Auth::user()->canAccessOutlet($outletId)) {
            abort(403, 'Anda tidak memiliki hak akses ke outlet ini.');
        }

        return $outletId;
    }

    /**
     * Stasiun bisa berada di outlet lain dari outlet aktif admin (mis. superadmin
     * mengatur stasiun Depok) — validasi lewat hak akses outlet stasiun itu.
     */
    private function findStation(int $id): KitchenStation
    {
        $station = KitchenStation::findOrFail($id);

        if (! Auth::user()->canAccessOutlet($station->outlet_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke stasiun ini.');
        }

        return $station;
    }

    /**
     * Sinkronkan routing kategori dengan proteksi multi-tenancy:
     * kategori harus milik organisasi yang sama dengan stasiun.
     */
    private function syncCategories(KitchenStation $station, array $categoryIds): void
    {
        $orgId = Auth::user()->organization_id;

        $validIds = Category::whereIn('id', $categoryIds)
            ->where('organization_id', $orgId)
            ->pluck('id')
            ->all();

        $rejected = array_diff($categoryIds, $validIds);
        if (!empty($rejected)) {
            Log::warning('Percobaan mapping kategori lintas-organisasi ditolak.', [
                'station_id' => $station->id,
                'organization_id' => $orgId,
                'rejected_category_ids' => array_values($rejected),
            ]);
        }

        // Kategori asing didiamkan (dilewat), bukan error — aman untuk UI.
        $station->categories()->sync($validIds);
    }

    /**
     * Dispatch a broadcast event; never let a websocket failure break the API.
     */
    private function broadcast(object $event): void
    {
        try {
            event($event);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Broadcast gagal: ' . $e->getMessage());
        }
    }
}

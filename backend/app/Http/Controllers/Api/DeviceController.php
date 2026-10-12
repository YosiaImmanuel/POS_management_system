<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DevicePeripheral;
use App\Models\Register;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    // Registers
    public function getRegisters(Request $request, int $outletId): JsonResponse
    {
        $registers = Register::where('outlet_id', $outletId)->get();

        return response()->json([
            'success' => true,
            'data' => $registers,
        ]);
    }

    public function storeRegister(Request $request, int $outletId): JsonResponse
    {
        $validated = $request->validate([
            'register_number' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $register = Register::create([
            'outlet_id' => $outletId,
            ...$validated,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Register berhasil ditambahkan.',
            'data' => $register,
        ], 201);
    }

    // Devices
    public function getDevices(Request $request, int $outletId): JsonResponse
    {
        $devices = Device::with(['register', 'peripherals'])
            ->where('outlet_id', $outletId)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $devices,
        ]);
    }

    /**
     * Backoffice generate kode pairing aktivasi perangkat baru.
     */
    public function generatePairingCode(Request $request, int $outletId): JsonResponse
    {
        $validated = $request->validate([
            'device_name' => ['required', 'string', 'max:100'],
            'register_id' => ['nullable', 'exists:registers,id'],
            'platform' => ['nullable', 'in:WEB,ANDROID,WINDOWS,IOS'],
        ]);

        // Generate kode acak 6 karakter unik
        $pairingCode = strtoupper(Str::random(6));

        $device = Device::create([
            'outlet_id' => $outletId,
            'register_id' => $validated['register_id'] ?? null,
            'device_uid' => 'DEV-' . Str::uuid(),
            'device_name' => $validated['device_name'],
            'platform' => $validated['platform'] ?? 'WEB',
            'pairing_code' => $pairingCode,
            'pairing_code_expires_at' => now()->addMinutes(15),
            'status' => 'PENDING_PAIRING',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kode aktivasi perangkat berhasil dibuat. Berlaku selama 15 menit.',
            'data' => [
                'pairing_code' => $pairingCode,
                'expires_at' => $device->pairing_code_expires_at->toIso8601String(),
                'device_uid' => $device->device_uid,
                'device_id' => $device->id,
            ],
        ]);
    }

    /**
     * Terminal POS submit pairing code untuk aktivasi.
     */
    public function activateDevice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string'],
            'client_device_uid' => ['nullable', 'string'],
            'app_version' => ['nullable', 'string'],
        ]);

        $device = Device::with(['outlet', 'register'])
            ->where('pairing_code', strtoupper($validated['pairing_code']))
            ->where('status', 'PENDING_PAIRING')
            ->where('pairing_code_expires_at', '>', now())
            ->first();

        if (! $device) {
            return response()->json([
                'success' => false,
                'message' => 'Kode aktivasi tidak valid atau telah kadaluarsa.',
            ], 400);
        }

        $device->update([
            'device_uid' => $validated['client_device_uid'] ?? $device->device_uid,
            'app_version' => $validated['app_version'] ?? '1.0.0',
            'status' => 'ACTIVE',
            'pairing_code' => null,
            'pairing_code_expires_at' => null,
            'last_heartbeat_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Perangkat POS berhasil diaktivasi.',
            'data' => [
                'device_uid' => $device->device_uid,
                'device_name' => $device->device_name,
                'outlet' => $device->outlet,
                'register' => $device->register,
            ],
        ]);
    }

    /**
     * Heartbeat ping dari mesin POS kasir.
     */
    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_uid' => ['required', 'string'],
        ]);

        $device = Device::where('device_uid', $validated['device_uid'])->first();

        if ($device) {
            $device->update([
                'last_heartbeat_at' => now(),
                'ip_address' => $request->ip(),
            ]);
        }

        return response()->json([
            'success' => true,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * Simpan konfigurasi printer & peripheral.
     */
    public function updatePeripherals(Request $request, int $deviceId): JsonResponse
    {
        $device = Device::findOrFail($deviceId);

        // Perangkat hanya boleh dikelola bila berada di outlet dalam hak akses
        // pemohon (dan satu organisasi) — cegah perubahan peripheral lintas tenant.
        if (! $request->user()->canAccessOutlet((int) $device->outlet_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke perangkat outlet ini.',
                'error_code' => 'OUTLET_ACCESS_DENIED',
            ], 403);
        }

        $validated = $request->validate([
            'peripherals' => ['required', 'array'],
            'peripherals.*.peripheral_type' => ['required', 'string'],
            'peripherals.*.connection_type' => ['required', 'string'],
            'peripherals.*.ip_address' => ['nullable', 'string'],
            'peripherals.*.config' => ['nullable', 'array'],
        ]);

        $device->peripherals()->delete();

        foreach ($validated['peripherals'] as $p) {
            DevicePeripheral::create([
                'device_id' => $device->id,
                ...$p,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi perangkat keras berhasil disimpan.',
            'data' => $device->peripherals()->get(),
        ]);
    }
}

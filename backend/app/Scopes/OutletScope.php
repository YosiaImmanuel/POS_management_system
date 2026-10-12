<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Isolasi data level outlet/cabang aktif (BRU-12 — docs/tahapan/README §3.1).
 *
 * Dipasang hanya pada model yang selalu dibaca pada konteks terminal aktif
 * (shift kasir, order yang ditahan, area meja, station KDS). Konteks outlet
 * diambil dari X-Outlet-Id terminal POS (sudah divalidasi CheckActiveOutlet)
 * atau fallback outlet utama pemohon.
 *
 * Sengaja TIDAK dipasang pada:
 * - Register/Device — backoffice mengelola register lintas outlet dalam satu
 *   organisasi (route sudah divalidasi CheckActiveOutlet per outlet tujuan).
 * - Order — riwayat transaksi pelanggan memang lintas outlet (FRD-05);
 *   keamanan order tetap dijaga OrganizationScope + filter outlet eksplisit
 *   pada tiap endpoint.
 */
class OutletScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $outletId = auth()->user()?->current_outlet_id;

        if ($outletId === null) {
            return;
        }

        $builder->where($model->qualifyColumn('outlet_id'), $outletId);
    }
}

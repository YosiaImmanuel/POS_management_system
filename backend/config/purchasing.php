<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Ambang Approval Retur Pemasok
    |--------------------------------------------------------------------------
    |
    | PRD-14 FR-PUR-09: retur ke pemasok wajib disetujui bila dipersyaratkan
    | policy. PRD-16 KPI-05/BRU-17: aktivitas sensitif harus punya approval
    | dan approver tidak boleh pelaku aktivitas itu sendiri.
    |
    | Retur dengan nilai >= ambang ini hanya boleh berstatus SHIPPED (barang
    | keluar gudang) oleh pemegang purchasing:approve yang bukan pembuat retur.
    | Di bawah ambang, Outlet Manager boleh langsung memprosesnya agar
    | operasional tidak tersendat.
    |
    */
    'return_approval_threshold' => (float) env('PURCHASE_RETURN_APPROVAL_THRESHOLD', 1_000_000),
];

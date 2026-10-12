<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Isolasi data level organisasi/tenant (BRU-12 — docs/tahapan/README §3.1).
 *
 * Semua query model yang terdaftar otomatis difilter ke organisasi pemohon,
 * sehingga kebocoran data antar tenant tertutup bahkan untuk endpoint baru
 * yang lupa menulis where('organization_id', ...) secara manual.
 *
 * Scope tidak diterapkan bila tidak ada konteks organisasi:
 * - konteks console/seeder (tanpa auth),
 * - proses login publik (auth belum terbentuk),
 * - PLATFORM_ADMIN yang memang bersifat lintas-tenant (organization_id NULL).
 */
class OrganizationScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $organizationId = auth()->user()?->organization_id;

        if ($organizationId === null) {
            return;
        }

        $builder->where($model->qualifyColumn('organization_id'), $organizationId);
    }
}

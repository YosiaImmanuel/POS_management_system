<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Role;
use App\Models\User;

/**
 * Batas kewenangan pengelolaan staf dan gudang (BR-HQ-12, least privilege).
 *
 * Aturan:
 * - SUPERADMIN_HQ boleh mengelola seluruh staf organisasi, kecuali PLATFORM_ADMIN
 *   yang berada di luar tenant.
 * - STORE_MANAGER (Outlet Manager) hanya boleh mengelola staf operasional outlet
 *   miliknya: CASHIER, KITCHEN_STAFF, WAITER, KDS_DISPLAY.
 * - Role lain yang tidak terdaftar tidak boleh memberikan role apa pun.
 */
class RoleScope
{
    /**
     * Role yang pekerjaannya mencakup seluruh organisasi, bukan satu outlet:
     * katalog/laporan brand (PRD-04), keuangan (PRD-15), dan audit (PRD-10/15).
     */
    private const ORG_WIDE = [
        'SUPERADMIN_HQ',
        'FINANCE_HEAD',
        'AUDITOR',
    ];

    /** Role yang boleh diberikan Outlet Manager (PRD-03: scope outlet). */
    private const OUTLET_MANAGER_ASSIGNABLE = [
        'CASHIER',
        'KITCHEN_STAFF',
        'WAITER',
        'KDS_DISPLAY',
    ];

    /** Role operasional yang hanya relevan untuk outlet F&B. */
    private const FNB_ONLY_ROLES = [
        'KITCHEN_STAFF',
        'WAITER',
        'KDS_DISPLAY',
    ];

    /** ID role yang boleh diberikan aktor (global + role organisasinya). */
    public static function assignableRoleIds(User $actor): array
    {
        $query = Role::where(function ($q) use ($actor) {
            $q->whereNull('organization_id')
                ->orWhere('organization_id', $actor->organization_id);
        });

        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return $query->where('name', '!=', 'PLATFORM_ADMIN')->pluck('id')->all();
        }

        if ($actor->hasRole('STORE_MANAGER')) {
            $roleNames = self::OUTLET_MANAGER_ASSIGNABLE;

            // Outlet RETAIL tidak memakai role operasional F&B.
            if (self::actorBusinessType($actor) === 'RETAIL') {
                $roleNames = array_values(array_diff($roleNames, self::FNB_ONLY_ROLES));
            }

            return $query->whereIn('name', $roleNames)->pluck('id')->all();
        }

        return [];
    }

    /**
     * Tipe operasional outlet aktif aktor. Outlet tanpa template / tanpa tipe
     * dianggap HYBRID agar perilaku lama tetap sama.
     */
    private static function actorBusinessType(User $actor): string
    {
        return $actor->current_outlet?->business_type ?? 'HYBRID';
    }

    /** Nama role yang boleh diberikan aktor. */
    public static function assignableRoleNames(User $actor): array
    {
        return Role::whereIn('id', self::assignableRoleIds($actor))->pluck('name')->all();
    }

    /** Apakah aktor hanya berwenang pada brand yang di-assign (Brand Manager). */
    public static function isBrandScoped(User $actor): bool
    {
        return $actor->hasRole('BRAND_MANAGER') && ! $actor->hasRole('SUPERADMIN_HQ');
    }

    /** Brand yang boleh dikelola aktor. */
    public static function manageableBrandIds(User $actor): array
    {
        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return Brand::where('organization_id', $actor->organization_id)->pluck('id')->all();
        }

        if ($actor->hasRole('BRAND_MANAGER')) {
            return $actor->brands->pluck('id')->all();
        }

        return [];
    }

    /**
     * Brand yang boleh dibaca aktor pada katalog & inventori.
     * Null berarti tanpa batas brand (role org-wide). Outlet-scoped (Store
     * Manager) dibatasi ke brand outlet yang dikelolanya agar katalog dan
     * dropdown produk tidak menampilkan brand lain dalam organisasi yang sama.
     */
    public static function readableBrandIds(User $actor): ?array
    {
        if (self::isOrgWide($actor)) {
            return null;
        }

        if (self::isBrandScoped($actor)) {
            return self::manageableBrandIds($actor);
        }

        return Outlet::whereIn('id', self::manageableOutletIds($actor))
            ->whereNotNull('brand_id')
            ->distinct()
            ->pluck('brand_id')
            ->all();
    }

    /** Apakah aktor melihat data seluruh organisasi tanpa batas outlet. */
    public static function isOrgWide(User $actor): bool
    {
        return $actor->hasRole(self::ORG_WIDE);
    }

    /** Apakah aktor hanya berwenang pada outlet yang di-assign (Outlet Manager). */
    public static function isOutletScoped(User $actor): bool
    {
        return $actor->hasRole('STORE_MANAGER')
            && ! $actor->hasRole('SUPERADMIN_HQ')
            && ! self::isOrgWide($actor);
    }

    /**
     * Apakah aktor hanya berwenang pada region yang di-assign (Regional Manager).
     * Region berada di level organisasi, sehingga cakupannya melintasi brand.
     */
    public static function isRegionScoped(User $actor): bool
    {
        return $actor->hasRole('AREA_MANAGER')
            && ! $actor->hasRole('SUPERADMIN_HQ')
            && ! self::isOrgWide($actor);
    }

    /** Region yang boleh dipakai aktor. */
    public static function manageableRegionIds(User $actor): array
    {
        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return Region::where('organization_id', $actor->organization_id)->pluck('id')->all();
        }

        if ($actor->hasRole('AREA_MANAGER')) {
            return $actor->regions->pluck('id')->all();
        }

        return [];
    }

    /** Outlet yang boleh dipakai aktor saat mengelola staf/gudang. */
    public static function manageableOutletIds(User $actor): array
    {
        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return Outlet::where('organization_id', $actor->organization_id)->pluck('id')->all();
        }

        // Brand Manager: seluruh outlet milik brand yang dikelolanya.
        if (self::isBrandScoped($actor)) {
            return Outlet::where('organization_id', $actor->organization_id)
                ->whereIn('brand_id', self::manageableBrandIds($actor))
                ->pluck('id')->all();
        }

        // Regional Manager: seluruh outlet di region yang menjadi tanggung jawabnya.
        if (self::isRegionScoped($actor)) {
            return Outlet::where('organization_id', $actor->organization_id)
                ->whereIn('region_id', self::manageableRegionIds($actor))
                ->pluck('id')->all();
        }

        return $actor->outlets->pluck('id')->all();
    }

    /**
     * Outlet yang boleh dibaca aktor pada data operasional (purchasing, inventori).
     * Null berarti tidak dibatasi outlet — hanya untuk role org-wide (HQ, finance,
     * auditor) yang memang memantau seluruh organisasi.
     */
    public static function readableOutletIds(User $actor): ?array
    {
        if (self::isOrgWide($actor)) {
            return null;
        }

        return self::manageableOutletIds($actor);
    }

    /** Apakah gudang milik outlet tersebut masih dalam cakupan baca aktor. */
    public static function canAccessWarehouse(User $actor, ?int $outletId): bool
    {
        $ids = self::readableOutletIds($actor);

        return $ids === null || ($outletId !== null && in_array($outletId, $ids, true));
    }

    /**
     * Aktor hanya boleh mengubah user yang seluruh role dan outlet-nya berada
     * dalam kewenangannya — mencegah eskalasi hak akses.
     */
    public static function canManageUser(User $actor, User $target): bool
    {
        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return true;
        }

        $targetRoles = $target->roles->pluck('name')->all();

        if ($targetRoles === [] || array_diff($targetRoles, self::assignableRoleNames($actor)) !== []) {
            return false;
        }

        $manageableOutlets = self::manageableOutletIds($actor);

        return array_diff($target->outlets->pluck('id')->all(), $manageableOutlets) === [];
    }

    /**
     * Gudang hanya boleh dikelola HQ (termasuk gudang pusat) atau pengelola
     * outlet yang memiliki gudang tersebut.
     */
    public static function canManageWarehouse(User $actor, ?int $outletId): bool
    {
        if ($actor->hasRole('SUPERADMIN_HQ')) {
            return true;
        }

        return $outletId !== null
            && in_array($outletId, self::manageableOutletIds($actor), true);
    }
}

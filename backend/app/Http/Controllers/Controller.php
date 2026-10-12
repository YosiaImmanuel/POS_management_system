<?php

namespace App\Http\Controllers;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

abstract class Controller
{
    /**
     * Rule exists yang dibatasi ke organisasi pemohon.
     *
     * Rule exists berjalan di query builder mentah sehingga Global Scope
     * Eloquent TIDAK ikut berlaku — setiap validasi foreign key lintas tabel
     * tenant wajib memakai helper ini agar ID dari organisasi lain ditolak (422).
     */
    protected function orgExists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)
            ->where('organization_id', auth()->user()?->organization_id);
    }

    /**
     * Rule exists yang dibatasi ke outlet aktif pemohon (untuk tabel register/
     * shift yang bersifat per-terminal kasir).
     */
    protected function outletExists(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)
            ->where('outlet_id', auth()->user()?->current_outlet_id);
    }

    /**
     * Rule exists untuk role: role global (organization_id NULL, milik sistem)
     * atau role milik organisasi pemohon — cegah pemasangan role tenant lain.
     */
    protected function roleExists(): Exists
    {
        return Rule::exists('roles', 'id')->where(function ($query) {
            $query->whereNull('organization_id')
                ->orWhere('organization_id', auth()->user()?->organization_id);
        });
    }
}

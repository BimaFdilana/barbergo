<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Isolasi data multi-tenant.
 *
 * Saat yang login adalah owner sebuah barbershop, seluruh query model ini
 * otomatis dibatasi pada barbershop miliknya — owner A tidak akan pernah
 * melihat data owner B meski menebak ID di URL.
 *
 * Pelanggan dan superadmin tidak dibatasi (mereka memang perlu melihat
 * banyak gerai), begitu juga proses seeding/console yang tidak punya sesi.
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            $user = Auth::user();

            if ($user && $user->role === 'owner' && $user->barbershop_id) {
                $builder->where(
                    $builder->getModel()->getTable().'.barbershop_id',
                    $user->barbershop_id
                );
            }
        });

        // owner tidak perlu mengisi barbershop_id manual saat membuat data
        static::creating(function ($model) {
            $user = Auth::user();

            if (empty($model->barbershop_id) && $user && $user->role === 'owner') {
                $model->barbershop_id = $user->barbershop_id;
            }
        });
    }

    /** Lepas batasan tenant — hanya untuk kebutuhan superadmin/laporan platform. */
    public static function acrossTenants(): Builder
    {
        return static::query()->withoutGlobalScope('tenant');
    }
}

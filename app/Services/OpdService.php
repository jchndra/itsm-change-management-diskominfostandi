<?php

namespace App\Services;

use App\Exceptions\OpdException;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OpdService
{
    /**
     * @param  array{code?: string, name?: string}  $data
     */
    public function create(User $actor, array $data): Opd
    {
        Gate::forUser($actor)->authorize('create', Opd::class);

        $code = Str::upper(trim((string) ($data['code'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));

        if ($code === '' || mb_strlen($code) > 20) {
            throw new OpdException('Kode OPD wajib diisi dan maksimal 20 karakter.');
        }

        if (preg_match('/^[A-Z0-9-]+$/', $code) !== 1) {
            throw new OpdException('Kode OPD hanya boleh berisi huruf, angka, dan tanda hubung.');
        }

        if ($name === '' || mb_strlen($name) > 255) {
            throw new OpdException('Nama OPD wajib diisi dan maksimal 255 karakter.');
        }

        return DB::transaction(function () use ($actor, $code, $name): Opd {
            if (Opd::query()->where('code', $code)->exists()) {
                throw new OpdException("Kode OPD {$code} sudah digunakan.");
            }

            $opd = Opd::query()->create([
                'code' => $code,
                'name' => $name,
                'is_active' => true,
            ]);

            activity('master_data')
                ->performedOn($opd)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'opd_created',
                    'opd_code' => $opd->code,
                    'opd_name' => $opd->name,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} menambahkan OPD {$opd->name} ({$opd->code}).");

            return $opd;
        });
    }

    public function delete(User $actor, Opd $opd): void
    {
        Gate::forUser($actor)->authorize('delete', $opd);

        DB::transaction(function () use ($actor, $opd): void {
            $lockedOpd = Opd::query()
                ->whereKey($opd->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedOpd) {
                throw new OpdException('OPD tidak ditemukan atau sudah dihapus.');
            }

            $userCount = User::withTrashed()->where('opd_id', $lockedOpd->id)->count();
            $applicationCount = $lockedOpd->applications()->count();

            if ($userCount > 0 || $applicationCount > 0) {
                $usage = [];

                if ($userCount > 0) {
                    $usage[] = "{$userCount} akun pengguna";
                }

                if ($applicationCount > 0) {
                    $usage[] = "{$applicationCount} aplikasi";
                }

                throw new OpdException(
                    "OPD {$lockedOpd->name} tidak dapat dihapus karena masih digunakan oleh ".implode(' dan ', $usage).'.'
                );
            }

            $opdName = $lockedOpd->name;
            $opdCode = $lockedOpd->code;

            $lockedOpd->delete();

            activity('master_data')
                ->performedOn($lockedOpd)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'opd_deleted',
                    'opd_code' => $opdCode,
                    'opd_name' => $opdName,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} menghapus OPD {$opdName} ({$opdCode}).");
        });
    }
}

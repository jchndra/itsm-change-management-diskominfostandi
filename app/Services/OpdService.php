<?php

namespace App\Services;

use App\Enums\OpdCategory;
use App\Exceptions\OpdException;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class OpdService
{
    /**
     * @param  array{code?: string, name?: string, category?: string|null}  $data
     */
    public function create(User $actor, array $data): Opd
    {
        Gate::forUser($actor)->authorize('create', Opd::class);

        $code = $this->normalizeCode((string) ($data['code'] ?? ''));
        $name = $this->normalizeName((string) ($data['name'] ?? ''));
        $category = $this->normalizeCategory($data['category'] ?? null);

        $this->ensureCodeFormat($code);
        $this->ensureNameFormat($name);
        $this->ensureCategorySelected($category);

        return DB::transaction(function () use ($actor, $code, $name, $category): Opd {
            if (Opd::query()->where('code', $code)->exists()) {
                throw new OpdException("Kode OPD {$code} sudah digunakan.");
            }

            if (Opd::query()->where('name', $name)->exists()) {
                throw new OpdException("Nama OPD {$name} sudah digunakan.");
            }

            $opd = Opd::query()->create([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'is_active' => true,
            ]);

            activity('master_data')
                ->performedOn($opd)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'opd_created',
                    'opd_code' => $opd->code,
                    'opd_name' => $opd->name,
                    'opd_category' => $opd->category?->value,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} menambahkan OPD {$opd->name} ({$opd->code}).");

            return $opd;
        });
    }

    /**
     * @param  array{code?: string, name?: string, category?: string|null}  $data
     */
    public function update(User $actor, Opd $opd, array $data): Opd
    {
        Gate::forUser($actor)->authorize('update', $opd);

        $code = $this->normalizeCode((string) ($data['code'] ?? ''));
        $name = $this->normalizeName((string) ($data['name'] ?? ''));
        $category = $this->normalizeCategory($data['category'] ?? null);

        $this->ensureNameFormat($name);
        $this->ensureCategorySelected($category);

        return DB::transaction(function () use ($actor, $opd, $code, $name, $category): Opd {
            $lockedOpd = Opd::query()
                ->whereKey($opd->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedOpd) {
                throw new OpdException('OPD tidak ditemukan atau sudah dihapus.');
            }

            $codeChanged = $code !== $lockedOpd->code;

            if ($codeChanged) {
                if ($lockedOpd->hasIssuedRfcNumbers()) {
                    throw new OpdException('Kode OPD tidak dapat diubah karena sudah dipakai pada nomor RFC.');
                }

                $this->ensureCodeFormat($code);
            }

            if (Opd::query()->where('code', $code)->whereKeyNot($lockedOpd->getKey())->exists()) {
                throw new OpdException("Kode OPD {$code} sudah digunakan.");
            }

            if (Opd::query()->where('name', $name)->whereKeyNot($lockedOpd->getKey())->exists()) {
                throw new OpdException("Nama OPD {$name} sudah digunakan.");
            }

            $old = [];
            $new = [];
            $currentValues = [
                'code' => $lockedOpd->code,
                'name' => $lockedOpd->name,
                'category' => $lockedOpd->category?->value,
            ];
            $newValues = [
                'code' => $code,
                'name' => $name,
                'category' => $category,
            ];

            foreach ($newValues as $field => $newValue) {
                if ((string) $currentValues[$field] !== (string) $newValue) {
                    $old[$field] = $currentValues[$field];
                    $new[$field] = $newValue;
                }
            }

            if ($new === []) {
                return $lockedOpd;
            }

            $lockedOpd->update([
                'code' => $code,
                'name' => $name,
                'category' => $category,
            ]);

            activity('master_data')
                ->performedOn($lockedOpd)
                ->causedBy($actor)
                ->withProperties([
                    'event' => 'opd_updated',
                    'old' => $old,
                    'new' => $new,
                    'ip' => request()->ip(),
                ])
                ->log("{$actor->name} memperbarui OPD {$lockedOpd->name} ({$lockedOpd->code}).");

            return $lockedOpd->fresh();
        });
    }

    public function setActive(User $actor, Opd $opd, bool $active): Opd
    {
        Gate::forUser($actor)->authorize('toggleActive', $opd);

        return DB::transaction(function () use ($actor, $opd, $active): Opd {
            $lockedOpd = Opd::query()
                ->whereKey($opd->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedOpd) {
                throw new OpdException('OPD tidak ditemukan atau sudah dihapus.');
            }

            if ((bool) $lockedOpd->is_active === $active) {
                return $lockedOpd;
            }

            $lockedOpd->update(['is_active' => $active]);

            activity('master_data')
                ->performedOn($lockedOpd)
                ->causedBy($actor)
                ->withProperties([
                    'event' => $active ? 'opd_activated' : 'opd_deactivated',
                    'opd_code' => $lockedOpd->code,
                    'opd_name' => $lockedOpd->name,
                    'ip' => request()->ip(),
                ])
                ->log(
                    $active
                        ? "{$actor->name} mengaktifkan OPD {$lockedOpd->name} ({$lockedOpd->code})."
                        : "{$actor->name} menonaktifkan OPD {$lockedOpd->name} ({$lockedOpd->code})."
                );

            return $lockedOpd->fresh();
        });
    }

    private function normalizeCode(string $code): string
    {
        return Str::upper(trim($code));
    }

    private function normalizeName(string $name): string
    {
        return trim($name);
    }

    private function normalizeCategory(mixed $category): ?string
    {
        if (! is_string($category)) {
            return null;
        }

        $category = trim($category);

        if ($category === '') {
            return null;
        }

        if (! OpdCategory::isValid($category)) {
            throw new OpdException('Kategori OPD tidak valid.');
        }

        return $category;
    }

    private function ensureCodeFormat(string $code): void
    {
        if (preg_match('/^[A-Z0-9]{2,20}$/', $code) !== 1) {
            throw new OpdException('Kode OPD harus terdiri dari 2–20 karakter berupa huruf atau angka.');
        }
    }

    private function ensureNameFormat(string $name): void
    {
        if ($name === '' || mb_strlen($name) > 255) {
            throw new OpdException('Nama OPD wajib diisi dan maksimal 255 karakter.');
        }
    }

    private function ensureCategorySelected(?string $category): void
    {
        if ($category === null) {
            throw new OpdException('Kategori OPD wajib dipilih.');
        }
    }
}

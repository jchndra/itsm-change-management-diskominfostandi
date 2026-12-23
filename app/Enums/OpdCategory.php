<?php

namespace App\Enums;

enum OpdCategory: string
{
    case SEKRETARIAT = 'sekretariat';
    case DINAS = 'dinas';
    case BADAN = 'badan';
    case RSUD = 'rsud';
    case KECAMATAN = 'kecamatan';

    public function label(): string
    {
        return match ($this) {
            self::SEKRETARIAT => 'Sekretariat & Inspektorat',
            self::DINAS => 'Dinas Daerah & Satpol PP',
            self::BADAN => 'Badan Daerah',
            self::RSUD => 'Rumah Sakit Umum Daerah',
            self::KECAMATAN => 'Kecamatan',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $category): string => $category->value, self::cases());
    }

    public static function isValid(string $value): bool
    {
        return in_array($value, self::values(), true);
    }

    public static function labelFor(self|string|null $value): string
    {
        if ($value instanceof self) {
            return $value->label();
        }

        return self::tryFrom((string) $value)?->label() ?? 'Lainnya';
    }
}

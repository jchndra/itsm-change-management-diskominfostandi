<?php

namespace App\Enums;

enum ReleaseTeamDivision: string
{
    case APLIKASI = 'Aplikasi';
    case INFRASTRUKTUR_JARINGAN = 'Infrastruktur Jaringan';
    case PUSAT_DATA = 'Pusat Data';

    public function label(): string
    {
        return $this->value;
    }

    /**
     * Grup Tim Rilis yang dipakai fitur banner dashboard.
     */
    public function teamGroup(): string
    {
        return match ($this) {
            self::APLIKASI => 'aplikasi',
            self::INFRASTRUKTUR_JARINGAN => 'jaringan',
            self::PUSAT_DATA => 'database',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $division): string => $division->value, self::cases());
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

        return self::tryFrom((string) $value)?->label() ?? 'Bagian tidak dikenal';
    }
}

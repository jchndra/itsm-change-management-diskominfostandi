<?php

namespace App\Support;

class ReleaseTaskStatus
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'pending' => 'Menunggu',
        'in_progress' => 'Dikerjakan',
        'successful' => 'Selesai',
        'rolled_back' => 'Belum Berhasil',
        'cancelled' => 'Dibatalkan',
    ];

    /**
     * Palet badge status tugas yang sama dengan tab Per RFC.
     *
     * @var array<string, string>
     */
    private const CLASSES = [
        'pending' => 'bg-amber-100 text-amber-700',
        'in_progress' => 'bg-blue-100 text-blue-700',
        'successful' => 'bg-emerald-100 text-emerald-700',
        'rolled_back' => 'bg-amber-100 text-amber-800',
        'cancelled' => 'bg-slate-100 text-slate-600',
    ];

    /**
     * Warna penanda segmen beban kerja; rose tetap khusus untuk keterlambatan.
     *
     * @var array<string, string>
     */
    private const ACCENTS = [
        'pending' => 'bg-amber-400',
        'in_progress' => 'bg-blue-500',
        'successful' => 'bg-emerald-500',
        'rolled_back' => 'bg-orange-300',
        'cancelled' => 'bg-slate-400',
    ];

    public static function label(?string $status): string
    {
        $status = (string) $status;

        return self::LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    public static function classes(?string $status): string
    {
        return self::CLASSES[(string) $status] ?? 'bg-slate-100 text-slate-600';
    }

    public static function accent(?string $status): string
    {
        return self::ACCENTS[(string) $status] ?? 'bg-slate-400';
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return self::LABELS;
    }
}

<?php

namespace App\Support;

use App\Enums\OpdCategory;
use App\Models\Opd;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OpdOptionGrouper
{
    /**
     * Kelompokkan OPD berdasarkan kategori enum, dengan OPD tanpa kategori
     * sebagai "Lainnya" di urutan terakhir. Nama diurutkan abjad per grup.
     *
     * @param  Collection<int, Opd>  $opds
     * @return Collection<int, array{label: string, opds: Collection<int, Opd>}>
     */
    public static function group(Collection $opds): Collection
    {
        $groups = collect();

        foreach (OpdCategory::cases() as $category) {
            $groupOpds = $opds
                ->filter(fn (Opd $opd): bool => $opd->category === $category)
                ->sortBy(fn (Opd $opd): string => Str::lower($opd->name))
                ->values();

            if ($groupOpds->isNotEmpty()) {
                $groups->push([
                    'label' => $category->label(),
                    'opds' => $groupOpds,
                ]);
            }
        }

        $uncategorizedOpds = $opds
            ->filter(fn (Opd $opd): bool => $opd->category === null)
            ->sortBy(fn (Opd $opd): string => Str::lower($opd->name))
            ->values();

        if ($uncategorizedOpds->isNotEmpty()) {
            $groups->push([
                'label' => 'Lainnya',
                'opds' => $uncategorizedOpds,
            ]);
        }

        return $groups;
    }
}

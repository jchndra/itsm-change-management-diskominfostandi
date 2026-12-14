<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai lama yang pernah dipakai untuk bagian Tim Rilis.
     *
     * @var array<string, string>
     */
    private const LEGACY_DIVISIONS = [
        'DevOps Engineer' => 'Aplikasi',
        'Application Support' => 'Aplikasi',
        'APLIKASI' => 'Aplikasi',
        'Aplikasi' => 'Aplikasi',
        'System Administrator' => 'Infrastruktur Jaringan',
        'Infrastruktur Jaringan' => 'Infrastruktur Jaringan',
        'Data Center Engineer' => 'Pusat Data',
        'Pusat Data' => 'Pusat Data',
    ];

    /**
     * @var array<int, string>
     */
    private const DIVISIONS = [
        'Aplikasi',
        'Infrastruktur Jaringan',
        'Pusat Data',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('release_team_members')) {
            return;
        }

        $unknownDivisions = DB::table('release_team_members')
            ->whereNotIn('role_title', array_keys(self::LEGACY_DIVISIONS))
            ->distinct()
            ->orderBy('role_title')
            ->pluck('role_title')
            ->all();

        if ($unknownDivisions !== []) {
            throw new RuntimeException(
                'Bagian Tim Rilis tidak dikenal: '.implode(', ', $unknownDivisions).
                '. Petakan nilai tersebut ke Aplikasi, Infrastruktur Jaringan, atau Pusat Data sebelum menjalankan migrasi.'
            );
        }

        foreach (self::LEGACY_DIVISIONS as $legacyDivision => $division) {
            if ($legacyDivision === $division) {
                continue;
            }

            DB::table('release_team_members')
                ->where('role_title', $legacyDivision)
                ->update([
                    'role_title' => $division,
                    'updated_at' => now(),
                ]);
        }

        $remainingUnknownDivisions = DB::table('release_team_members')
            ->whereNotIn('role_title', self::DIVISIONS)
            ->distinct()
            ->orderBy('role_title')
            ->pluck('role_title')
            ->all();

        if ($remainingUnknownDivisions !== []) {
            throw new RuntimeException(
                'Normalisasi bagian Tim Rilis gagal untuk nilai: '.implode(', ', $remainingUnknownDivisions).'.'
            );
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "ALTER TABLE release_team_members ADD CONSTRAINT release_team_members_role_title_check CHECK (role_title IN ('Aplikasi', 'Infrastruktur Jaringan', 'Pusat Data'))"
            );
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('release_team_members')) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE release_team_members DROP CHECK release_team_members_role_title_check');
        }
    }
};

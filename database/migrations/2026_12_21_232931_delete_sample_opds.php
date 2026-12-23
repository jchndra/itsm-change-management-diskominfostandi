<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hapus OPD dummy lama setelah memastikan tidak ada data yang masih merujuk.
     */
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('opds')) {
            return;
        }

        $targetOpdId = DB::table('opds')
            ->where('code', 'DISKOMINFOSTANDI')
            ->value('id');

        if ($targetOpdId === null) {
            return;
        }

        $sampleOpdIds = DB::table('opds')
            ->where(function ($query): void {
                $query->whereIn('code', ['PD01', 'PD02'])
                    ->orWhereIn('name', [
                        'Dinas Pelayanan Sample',
                        'Dinas Perencanaan Sample',
                    ]);
            })
            ->where('id', '!=', $targetOpdId)
            ->pluck('id');

        if ($sampleOpdIds->isEmpty()) {
            return;
        }

        if (DB::getSchemaBuilder()->hasTable('users')) {
            DB::table('users')
                ->whereIn('opd_id', $sampleOpdIds)
                ->update(['opd_id' => $targetOpdId]);
        }

        if (DB::getSchemaBuilder()->hasTable('applications')) {
            DB::table('applications')
                ->whereIn('opd_id', $sampleOpdIds)
                ->update(['opd_id' => $targetOpdId]);
        }

        DB::table('opds')->whereIn('id', $sampleOpdIds)->delete();
    }

    public function down(): void
    {
        // Data OPD dummy tidak dipulihkan agar tidak muncul kembali.
    }
};

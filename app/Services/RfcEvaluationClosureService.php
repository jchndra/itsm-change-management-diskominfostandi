<?php

namespace App\Services;

use App\Models\ChangeRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RfcEvaluationClosureService
{
    public function __construct(
        private RfcEvaluationService $evaluationService,
        private RfcClosureService $closureService,
    ) {}

    /**
     * Catat evaluasi dan tutup RFC dalam satu operasi atomik.
     *
     * Satu catatan dipakai untuk evaluasi sekaligus penutupan. Jika evaluasi
     * sudah pernah tercatat (data lama alur dua langkah), evaluasi dilewati
     * agar RFC lama tetap dapat ditutup.
     */
    public function recordAndClose(ChangeRequest $rfc, User $actor, string $notes): ChangeRequest
    {
        return DB::transaction(function () use ($rfc, $actor, $notes): ChangeRequest {
            $lockedRfc = ChangeRequest::query()
                ->whereKey($rfc->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedRfc && $lockedRfc->implementation()->whereNull('evaluated_at')->exists()) {
                $this->evaluationService->record($lockedRfc, $actor, $notes);
            }

            return $this->closureService->close($rfc, $actor, $notes);
        });
    }
}

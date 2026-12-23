<?php

use App\Enums\ReleaseTeamDivision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (ReleaseTeamDivision::cases() as $division) {
            DB::table('release_team_members')
                ->where('role_title', $division->value)
                ->update(['team_group' => $division->teamGroup()]);
        }
    }

    public function down(): void
    {
        //
    }
};

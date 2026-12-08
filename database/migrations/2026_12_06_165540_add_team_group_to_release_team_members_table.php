<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('release_team_members', function (Blueprint $table): void {
            $table->string('team_group', 30)->nullable()->after('role_title')->index();
        });

        DB::table('release_team_members')
            ->where('name', 'Tim Rilis Aplikasi')
            ->update(['team_group' => 'aplikasi']);

        DB::table('release_team_members')
            ->where('name', 'Tim Rilis Infrastruktur Jaringan')
            ->update(['team_group' => 'jaringan']);

        DB::table('release_team_members')
            ->where('name', 'Tim Rilis Pusat Data')
            ->update(['team_group' => 'database']);
    }

    public function down(): void
    {
        Schema::table('release_team_members', function (Blueprint $table): void {
            $table->dropIndex(['team_group']);
            $table->dropColumn('team_group');
        });
    }
};

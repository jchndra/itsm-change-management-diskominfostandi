<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('dashboard_banners')
            ->where('template', 'achievement')
            ->update(['template' => 'announcement']);
    }

    public function down(): void
    {
        DB::table('dashboard_banners')
            ->where('template', 'announcement')
            ->update(['template' => 'achievement']);
    }
};

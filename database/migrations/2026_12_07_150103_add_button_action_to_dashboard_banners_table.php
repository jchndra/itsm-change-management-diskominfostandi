<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dashboard_banners', function (Blueprint $table): void {
            $table->string('button_action', 20)->nullable()->after('button_url');
        });
    }

    public function down(): void
    {
        Schema::table('dashboard_banners', function (Blueprint $table): void {
            $table->dropColumn('button_action');
        });
    }
};

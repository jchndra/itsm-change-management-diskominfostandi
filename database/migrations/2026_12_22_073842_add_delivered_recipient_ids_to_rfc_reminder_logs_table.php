<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rfc_reminder_logs', function (Blueprint $table) {
            $table->json('delivered_user_ids')->nullable()->after('since_at');
            $table->dateTime('sent_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('rfc_reminder_logs')
            ->whereNull('sent_at')
            ->update(['sent_at' => now()]);

        Schema::table('rfc_reminder_logs', function (Blueprint $table) {
            $table->dateTime('sent_at')->nullable(false)->change();
            $table->dropColumn('delivered_user_ids');
        });
    }
};

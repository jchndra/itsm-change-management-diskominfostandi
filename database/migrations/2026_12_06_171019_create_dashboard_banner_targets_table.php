<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_banner_targets', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('dashboard_banner_id')
                ->constrained('dashboard_banners')
                ->cascadeOnDelete();

            $table->string('audience', 30);

            $table->timestamps();

            $table->unique(
                ['dashboard_banner_id', 'audience'],
                'dashboard_banner_targets_unique'
            );

            $table->index('audience');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_banner_targets');
    }
};

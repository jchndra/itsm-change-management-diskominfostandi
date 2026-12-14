<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_banner_details', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('dashboard_banner_id')
                ->unique()
                ->constrained('dashboard_banners')
                ->cascadeOnDelete();

            $table->json('content')->nullable();
            $table->json('design_settings')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_banner_details');
    }
};

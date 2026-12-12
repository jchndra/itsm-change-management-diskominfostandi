<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_banner_attachments', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('dashboard_banner_id')
                ->constrained('dashboard_banners')
                ->cascadeOnDelete();

            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->unsignedSmallInteger('position')->default(0);

            $table->timestamps();

            $table->index(['dashboard_banner_id', 'position'], 'dashboard_banner_attachments_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_banner_attachments');
    }
};

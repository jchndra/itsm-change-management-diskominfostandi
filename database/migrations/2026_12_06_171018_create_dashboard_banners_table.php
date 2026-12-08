<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_banners', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('owner_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('template', 30)->default('standard');

            $table->string('label', 20)->nullable();
            $table->string('title', 60);
            $table->string('description', 160)->nullable();

            $table->string('button_text', 30)->nullable();
            $table->string('button_url', 2048)->nullable();

            $table->string('highlight_text', 100)->nullable();
            $table->string('quote_text', 255)->nullable();

            $table->string('background_color', 7)->default('#1D4ED8');
            $table->string('text_color', 7)->default('#FFFFFF');

            $table->string('image_path')->nullable();
            $table->string('audio_path')->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(false);

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
            $table->index(['owner_user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_banners');
    }
};

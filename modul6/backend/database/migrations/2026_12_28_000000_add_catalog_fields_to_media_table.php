<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Hanya menambah kolom, data lama tidak diubah. Kolom nullable untuk media lama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->string('type', 30)->nullable();
            $table->string('genre', 100)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->boolean('is_available')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropColumn(['type', 'genre', 'year', 'is_available']);
        });
    }
};

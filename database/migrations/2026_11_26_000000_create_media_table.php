<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('type', 30);
            $table->string('genre', 100);
            $table->unsignedSmallInteger('year');
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            $table->index(['genre', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};

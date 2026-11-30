<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->date('visible_from')->nullable();
            $table->date('visible_until')->nullable();
            $table->timestamps();
        });

        Schema::create('category_song', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'song_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_song');
        Schema::dropIfExists('categories');
    }
};

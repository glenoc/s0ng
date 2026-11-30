<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_manage_users')->default(false);
            $table->boolean('can_manage_songs')->default(false);
            $table->boolean('can_transpose_songs')->default(false);
        });

        DB::table('users')->update([
            'can_manage_songs' => true,
            'can_transpose_songs' => true,
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['can_manage_users', 'can_manage_songs', 'can_transpose_songs']);
        });
    }
};

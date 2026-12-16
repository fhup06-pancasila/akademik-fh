<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transkripatribut', function (Blueprint $table) {
            $table->string('prodi_id', 2)->nullable();
            $table->unique(['prodi_id', 'thakad'], 'transkripatribut_prodi_periode_unique');
        });
    }

    public function down(): void
    {
        Schema::table('transkripatribut', function (Blueprint $table) {
            $table->dropUnique('transkripatribut_prodi_periode_unique');
            $table->dropColumn('prodi_id');
        });
    }
};

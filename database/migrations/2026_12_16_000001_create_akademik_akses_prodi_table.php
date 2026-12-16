<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akademik_akses_prodi', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('prodi_id', 2);
            $table->primary(['user_id', 'prodi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akademik_akses_prodi');
    }
};

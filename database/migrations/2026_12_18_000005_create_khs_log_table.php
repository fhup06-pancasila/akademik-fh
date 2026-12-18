<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Hosting may already have imported database/sql/khs_log.sql.
        if (Schema::hasTable('khs_log')) {
            return;
        }

        Schema::create('khs_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('khs_id')->index();
            $table->string('aksi', 20);
            $table->string('sebelum', 2)->nullable();
            $table->string('sesudah', 2)->nullable();
            $table->string('jenis_lama', 1)->nullable();
            $table->string('jenis_baru', 1)->nullable();
            $table->string('petugas', 20);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        // Preserve the grade audit trail on rollback, including manually imported tables.
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createMissing('agama', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nmagama', 50)->nullable();
        }, 'latin1_general_ci');

        $this->createMissing('jenis_mk', function (Blueprint $table) {
            $table->string('id', 1)->primary();
            $table->string('nmjenis_mk', 100);
            $table->string('coursetypename', 100)->nullable();
            $table->string('nourut', 3)->nullable();
        });

        $this->createMissing('jenis_kelamin', function (Blueprint $table) {
            $table->string('id', 1)->primary();
            $table->string('nmjk', 50)->nullable();
        }, 'latin1_general_ci');

        $this->createMissing('predikat_kelulusan', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nama_predikat', 30)->nullable();
            $table->string('nama_predikat_eng', 50)->nullable();
        }, 'utf8mb3_general_ci');

        $this->createMissing('dosen', function (Blueprint $table) {
            $table->integer('seq_id', true);
            $table->string('npd', 10)->nullable();
            $table->string('nidn', 20)->nullable();
            $table->string('nama', 100);
            $table->string('pendidikan_magister', 255);
            $table->string('pendidikan_doktor', 255);
            $table->string('bidang_keahlian', 255)->nullable();
            $table->string('status_dosen', 50);
            $table->enum('kesesuaian_kompetensi_inti_ps', ['YA', 'TIDAK']);
            $table->enum('jabatan_akademik', ['TENAGA PENGAJAR', 'LEKTOR', 'ASISTEN AHLI', 'LEKTOR KEPALA', 'GURU BESAR']);
            $table->string('sertifikasi_profesional', 255);
            $table->string('sertifikasi_kompetensi', 255);
            $table->string('matakuliah_diampu', 255);
            $table->enum('pendidikan_tertinggi', ['S1', 'S2', 'S3']);
            $table->string('matakuliah_diampu_ps_lain', 255);
            $table->enum('kesesuaian_bidang_keahlian', ['YA', 'TIDAK']);
            $table->enum('status', ['TETAP', 'TIDAK TETAP']);
            $table->enum('keterangan', ['AKTIF', 'TIDAK AKTIF', 'TUGAS BELAJAR', 'PURNABAKTI', 'MENINGGAL'])->nullable();
            $table->enum('status_forlap', ['YA', 'TIDAK'])->nullable();
            $table->string('prodi', 30);
            $table->enum('sertifikasi', ['YA', 'TIDAK']);
            $table->string('doc', 200);
            $table->unique(['nidn', 'prodi'], 'nidn_prodi_unique');
        });
    }

    private function createMissing(string $name, Closure $columns, string $collation = 'latin1_swedish_ci'): void
    {
        if (Schema::hasTable($name)) {
            return;
        }

        Schema::create($name, function (Blueprint $table) use ($columns, $collation) {
            $table->engine = 'InnoDB';
            $table->charset = explode('_', $collation)[0];
            $table->collation = $collation;
            $columns($table);
        });
    }

    public function down(): void
    {
        // Tabel dapat berasal dari database lama. Jangan hapus data saat rollback.
    }
};

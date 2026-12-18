<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminatan', function (Blueprint $table) {
            $table->string('kode_dikti', 5)->nullable();
            $table->index(['kode_dikti', 'kurikulum'], 'peminatan_dikti_kurikulum_index');
        });
    }

    public function down(): void
    {
        Schema::table('peminatan', function (Blueprint $table) {
            $table->dropIndex('peminatan_dikti_kurikulum_index');
            $table->dropColumn('kode_dikti');
        });
    }
};

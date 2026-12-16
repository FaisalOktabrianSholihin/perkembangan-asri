<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keterangan umum per divisi pada setiap laporan (mis. "Sudah diaudit", "Menunggu jadwal").
     */
    public function up(): void
    {
        Schema::table('progress_reports', function (Blueprint $table): void {
            $table->json('division_notes')->nullable()->after('division_stats');
        });
    }

    public function down(): void
    {
        Schema::table('progress_reports', function (Blueprint $table): void {
            $table->dropColumn('division_notes');
        });
    }
};

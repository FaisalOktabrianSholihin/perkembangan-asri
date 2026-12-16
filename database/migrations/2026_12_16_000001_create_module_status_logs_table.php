<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat setiap perubahan status modul (dari Kelola Modul maupun Laporan Mingguan).
     */
    public function up(): void
    {
        Schema::create('module_status_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('division_name');
            $table->string('menu');
            $table->string('module_name');
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->date('changed_on')->index();
            $table->string('source', 20)->default('kelola');
            $table->foreignId('progress_report_id')->nullable()->constrained('progress_reports')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_status_logs');
    }
};

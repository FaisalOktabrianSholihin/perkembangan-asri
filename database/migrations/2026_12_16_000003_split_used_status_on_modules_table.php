<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Digunakan" dipecah menjadi "Sering Digunakan" & "Jarang Digunakan".
     * Modul yang sebelumnya "Digunakan" dianggap "Sering Digunakan"; ubah ke "Jarang" saat audit.
     */
    public function up(): void
    {
        DB::table('modules')->where('status', 'Digunakan')->update(['status' => 'Sering Digunakan']);

        Schema::table('modules', function (Blueprint $table): void {
            $table->string('status')->default('Sering Digunakan')->change();
        });
    }

    public function down(): void
    {
        DB::table('modules')->whereIn('status', ['Sering Digunakan', 'Jarang Digunakan'])->update(['status' => 'Digunakan']);
        DB::table('modules')->where('status', 'Dinonaktifkan')->update(['status' => 'Tidak Digunakan']);

        Schema::table('modules', function (Blueprint $table): void {
            $table->string('status')->default('Digunakan')->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('progress_reports', function (Blueprint $table): void {
            $table->id();
            $table->date('report_date')->index();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->boolean('is_baseline')->default(false)->index();
            $table->string('minutes_path')->nullable();
            $table->string('minutes_name')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('used')->default(0);
            $table->unsignedInteger('unused')->default(0);
            $table->unsignedInteger('needs_update')->default(0);
            $table->decimal('pct', 5, 1)->default(0);
            $table->json('division_stats')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('progress_report_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('progress_report_id')->constrained('progress_reports')->cascadeOnDelete();
            $table->foreignId('module_id')->nullable()->constrained('modules')->nullOnDelete();
            $table->string('division_name');
            $table->string('menu');
            $table->string('module_name');
            $table->string('old_status');
            $table->string('new_status');
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('progress_report_items');
        Schema::dropIfExists('progress_reports');
    }
};

<?php

namespace App\Models;

use App\Enums\ModuleStatus;
use App\Support\ModuleLogContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['division_id', 'menu', 'name', 'status', 'notes', 'sort_order'])]
class Module extends Model
{
    /**
     * Catat otomatis setiap modul baru, perubahan status, dan penghapusan
     * agar riwayat lama tetap terlihat.
     */
    protected static function booted(): void
    {
        static::created(static function (Module $module): void {
            $module->logStatus(ModuleStatusLog::STATUS_NEW, $module->statusValue());
        });

        static::updated(static function (Module $module): void {
            if ($module->wasChanged('status')) {
                $old = $module->getOriginal('status');
                $module->logStatus($old instanceof ModuleStatus ? $old->value : (string) $old, $module->statusValue());
            }
        });

        static::deleting(static function (Module $module): void {
            $module->logStatus($module->statusValue(), ModuleStatusLog::STATUS_DELETED);
        });
    }

    public function statusValue(): string
    {
        return $this->status instanceof ModuleStatus ? $this->status->value : (string) $this->status;
    }

    private function logStatus(?string $old, string $new): void
    {
        $reportId = ModuleLogContext::reportId();

        ModuleStatusLog::query()->create([
            'module_id' => $new === ModuleStatusLog::STATUS_DELETED ? null : $this->id,
            'division_name' => $this->division()->value('name') ?? '-',
            'menu' => $this->menu,
            'module_name' => $this->name,
            'old_status' => $old,
            'new_status' => $new,
            'changed_on' => ModuleLogContext::date(),
            'source' => $reportId ? ModuleStatusLog::SOURCE_REPORT : ModuleStatusLog::SOURCE_KELOLA,
            'progress_report_id' => $reportId,
            'notes' => ModuleLogContext::notes() ?? $this->notes,
            'user_id' => Auth::id(),
        ]);
    }

    /**
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ModuleStatus::class,
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'report_date', 'title', 'summary', 'is_baseline', 'minutes_path', 'minutes_name',
    'total', 'used', 'unused', 'needs_update', 'pct', 'division_stats', 'division_notes', 'user_id',
])]
class ProgressReport extends Model
{
    /** Pilihan keterangan umum audit per divisi. */
    public const AUDIT_STATUSES = ['Sudah diaudit', 'Dalam proses', 'Menunggu jadwal', 'Belum dijadwalkan'];

    /**
     * @return HasMany<ProgressReportItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProgressReportItem::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'is_baseline' => 'boolean',
            'division_stats' => 'array',
            'division_notes' => 'array',
            'pct' => 'float',
            'total' => 'integer',
            'used' => 'integer',
            'unused' => 'integer',
            'needs_update' => 'integer',
        ];
    }
}

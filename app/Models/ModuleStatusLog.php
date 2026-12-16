<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'module_id', 'division_name', 'menu', 'module_name', 'old_status', 'new_status',
    'changed_on', 'source', 'progress_report_id', 'notes', 'user_id',
])]
class ModuleStatusLog extends Model
{
    public const SOURCE_KELOLA = 'kelola';

    public const SOURCE_REPORT = 'laporan';

    public const STATUS_NEW = 'Baru';

    public const STATUS_DELETED = 'Dihapus';

    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return BelongsTo<ProgressReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(ProgressReport::class, 'progress_report_id');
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
        return ['changed_on' => 'date'];
    }
}

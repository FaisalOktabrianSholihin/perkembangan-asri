<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'progress_report_id', 'module_id', 'division_name', 'menu', 'module_name',
    'old_status', 'new_status', 'notes',
])]
class ProgressReportItem extends Model
{
    /**
     * @return BelongsTo<ProgressReport, $this>
     */
    public function report(): BelongsTo
    {
        return $this->belongsTo(ProgressReport::class, 'progress_report_id');
    }

    /**
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}

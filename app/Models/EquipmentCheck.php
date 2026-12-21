<?php

namespace App\Models;

use App\Enums\EquipmentCheckResult;
use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One weekly check of a gear item. Written only by App\Services\EquipmentChecks. */
class EquipmentCheck extends Model
{
    use BelongsToBranch;

    protected $fillable = ['branch_id', 'equipment_item_id', 'checked_by', 'result', 'note', 'checked_at'];

    protected function casts(): array
    {
        return [
            'result' => EquipmentCheckResult::class,
            'checked_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}

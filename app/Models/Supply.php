<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something the team uses up, like AA batteries or gaff tape. low_at is the count that counts as running low (0 = no alert). */
class Supply extends Model
{
    use BelongsToBranch;

    /** alerted_at is never fillable: only SupplyStock sets it. */
    protected $fillable = ['branch_id', 'name', 'unit', 'quantity', 'low_at', 'notes'];

    protected $attributes = ['quantity' => 0, 'low_at' => 0];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'low_at' => 'integer',
            'alerted_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isLow(): bool
    {
        return $this->low_at > 0 && $this->quantity <= $this->low_at;
    }
}

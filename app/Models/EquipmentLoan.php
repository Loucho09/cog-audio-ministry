<?php

namespace App\Models;

use App\Enums\ReturnCondition;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\EquipmentLoanFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(EquipmentLoanFactory::class)]
class EquipmentLoan extends Model
{
    use BelongsToBranch, HasFactory;

    protected $fillable = [
        'equipment_item_id', 'branch_id', 'user_id', 'borrowed_at', 'due_at',
        'returned_at', 'returned_by_id', 'return_condition', 'return_note',
    ];

    protected function casts(): array
    {
        return [
            'borrowed_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'return_condition' => ReturnCondition::class,
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull($query->getModel()->getTable().'.returned_at');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EquipmentItem::class, 'equipment_item_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by_id');
    }
}

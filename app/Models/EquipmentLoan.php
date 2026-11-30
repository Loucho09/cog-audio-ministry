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

    /** A loan always lives in its item's branch, whatever the caller passed. */
    protected static function booted(): void
    {
        static::creating(function (EquipmentLoan $loan) {
            if ($loan->equipment_item_id !== null) {
                $loan->branch_id = EquipmentItem::query()->whereKey($loan->equipment_item_id)->value('branch_id');
            }
        });
    }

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

    /** Only the first name is ever shown to other members (privacy). Null when the account was deleted. */
    public function borrowerFirstName(): ?string
    {
        $name = trim((string) $this->borrower?->name);

        return $name === '' ? null : preg_split('/\s+/', $name)[0];
    }

    public function returnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_by_id');
    }
}

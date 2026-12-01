<?php

namespace App\Models;

use App\Enums\TrainingLevel;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\TrainingRecordFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(TrainingRecordFactory::class)]
class TrainingRecord extends Model
{
    use BelongsToBranch, HasFactory;

    protected $fillable = [
        'branch_id', 'user_id', 'skill_id', 'level', 'trained_on',
        'trainer_id', 'trainer_name', 'notes', 'recorded_by_id',
    ];

    protected function casts(): array
    {
        return [
            'level' => TrainingLevel::class,
            'trained_on' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function skill(): BelongsTo
    {
        return $this->belongsTo(Skill::class);
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    /** Trainer account name, or the free-text name for outside trainers. */
    public function trainerLabel(): ?string
    {
        return $this->trainer?->name ?? $this->trainer_name;
    }
}

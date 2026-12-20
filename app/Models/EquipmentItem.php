<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use App\Models\Concerns\BelongsToBranch;
use Database\Factories\EquipmentItemFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[UseFactory(EquipmentItemFactory::class)]
class EquipmentItem extends Model
{
    use BelongsToBranch, HasFactory;

    /** qr_token is never fillable: it is generated on create and never set by input. */
    protected $fillable = ['branch_id', 'name', 'category', 'serial_no', 'location', 'status', 'notes', 'last_checked_at'];

    protected $attributes = ['status' => 'available'];

    protected static function booted(): void
    {
        static::creating(function (EquipmentItem $item) {
            if (empty($item->qr_token)) {
                $item->qr_token = static::newToken();
            }
        });
    }

    /** A random, unused 32 char token (retries on the rare collision). */
    public static function newToken(): string
    {
        do {
            $token = Str::random(32);
        } while (static::query()->where('qr_token', $token)->exists());

        return $token;
    }

    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
            'last_checked_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(EquipmentLoan::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(EquipmentCheck::class);
    }

    public function openLoan(): HasOne
    {
        return $this->hasOne(EquipmentLoan::class)->whereNull('returned_at')->latestOfMany();
    }
}

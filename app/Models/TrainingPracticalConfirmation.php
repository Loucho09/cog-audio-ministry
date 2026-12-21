<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An admin's sign-off on a member's in-person practical. Written only by App\Services\TrainingCertificates. */
class TrainingPracticalConfirmation extends Model
{
    // Every column is set by TrainingCertificates (forceFill), never mass assigned.
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

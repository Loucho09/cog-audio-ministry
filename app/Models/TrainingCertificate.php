<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A basic training certificate. Written only by App\Services\TrainingCertificates; the snapshot columns never change. */
class TrainingCertificate extends Model
{
    // Every column is set by TrainingCertificates (forceFill), never mass assigned.
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'lessons_count' => 'integer',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /** The code as printed: three groups of four, easier to read out and type. */
    public function displayCode(): string
    {
        return implode('-', str_split($this->code, 4));
    }
}

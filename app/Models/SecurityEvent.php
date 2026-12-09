<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Small audit log for account security changes (brain/Features/recovery-email.md). */
class SecurityEvent extends Model
{
    protected $fillable = ['actor_id', 'user_id', 'action', 'meta', 'ip'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    /** The account the event is about. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Who did it (null when the account owner or the system acted and was later deleted). */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

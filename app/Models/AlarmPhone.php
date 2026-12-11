<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A phone with the COG Audio app, or one that is still connecting. Read and written only by App\Services\DutyAlarm. */
class AlarmPhone extends Model
{
    /** Nothing: only App\Services\DutyAlarm writes here, never from request input. */
    protected $fillable = [];

    protected $hidden = ['browser_hash', 'challenge', 'code_hash', 'key_hash'];

    protected function casts(): array
    {
        return [
            'code_expires_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

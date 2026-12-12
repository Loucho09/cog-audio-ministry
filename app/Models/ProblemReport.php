<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** "Report a problem" from a signed-in member or admin. Only super-admin reads and resolves these. */
class ProblemReport extends Model
{
    protected $fillable = ['page_url', 'message'];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

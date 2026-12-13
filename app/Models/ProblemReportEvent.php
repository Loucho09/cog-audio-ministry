<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a ticket's history: an admin reply, a status change, or the member reopening it. Written only by App\Services\TicketFlow. */
class ProblemReportEvent extends Model
{
    public const REPLY = 'reply';

    public const STATUS = 'status';

    public const REOPENED = 'reopened';

    protected $fillable = ['type', 'from_status', 'to_status', 'body'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(ProblemReport::class, 'problem_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

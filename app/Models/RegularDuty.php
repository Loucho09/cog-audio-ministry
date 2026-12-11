<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One member who serves one duty at one weekly service, every week. Written only by App\Services\RegularVolunteers.
 * It has no branch of its own: the branch is the service's branch.
 */
class RegularDuty extends Model
{
    protected $fillable = ['user_id', 'service_id', 'duty_role_id', 'assigned_by'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function dutyRole(): BelongsTo
    {
        return $this->belongsTo(DutyRole::class);
    }
}

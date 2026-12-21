<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadCall extends Model
{
    public const STATUSES = [
        'connected' => 'Connected',
        'no_answer' => 'No Answer',
        'busy' => 'Busy',
        'switched_off' => 'Switched Off',
        'not_reachable' => 'Not Reachable',
        'invalid_number' => 'Invalid Number',
        'disconnected' => 'Disconnected',
        'callback_requested' => 'Callback Requested',
    ];

    private const LEGACY_STATUSES = [
        'not_interested' => 'connected',
        'not_connected' => 'not_reachable',
        'incorrect_number' => 'invalid_number',
        'next_followup' => 'callback_requested',
    ];

    protected $fillable = ['mobile', 'name', 'course_id', 'remarks', 'status', 'follow_up_date', 'called_by'];

    public function getStatusAttribute(?string $status): ?string
    {
        return self::LEGACY_STATUSES[$status] ?? $status;
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->whereIn('status', [$status, ...array_keys(self::LEGACY_STATUSES, $status, true)]);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}

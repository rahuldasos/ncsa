<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HardcopyRequest extends Model
{
    public const STATUSES = [
        'requested' => 'Requested',
        'processing' => 'Processed',
        'dispatched' => 'Dispatched',
        'delivered' => 'Delivered',
    ];

    protected $guarded = [];

    protected $casts = [
        'delivery_address' => 'encrypted:array',
        'document_types' => 'array',
        'dispatched_document_ids' => 'array',
        'dispatched_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public static function forEnrollment(Enrollment $enrollment): ?self
    {
        return static::where('enrollment_id', $enrollment->id)
            ->where('user_id', $enrollment->user_id)
            ->where('course_id', $enrollment->course_id)
            ->first();
    }

    public function addressEditable(): bool
    {
        return $this->status === 'requested';
    }

    public function nextStatus(): ?string
    {
        return match ($this->status) {
            'requested' => 'processing',
            'processing' => 'dispatched',
            'dispatched' => 'delivered',
            default => null,
        };
    }

    public function matchesEnrollment(Enrollment $enrollment): bool
    {
        return (int) $this->user_id === (int) $enrollment->user_id
            && (int) $this->course_id === (int) $enrollment->course_id;
    }
}

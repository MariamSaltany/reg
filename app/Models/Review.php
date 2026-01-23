<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'school_id',
        'user_id',
        'student_number',
        'hygiene',
        'management',
        'education_quality',
        'overall_rating',
        'parent_communication',
        'comment',
        'status',

        // approval/moderation
        'approved_at',
        'approved_by',
        'moderated_at',
        'moderated_by',
        'verified_at',
        'verified_by',
        'rejection_reason',

        // reporting
        'is_reported',
        'report_reason',
        'reported_at',
        'reported_by',

        // ✅ THESE WERE MISSING (IMPORTANT)
        'report_status',
        'report_resolved_at',
        'report_resolved_by',
    ];

    protected $casts = [
        'approved_at'         => 'datetime',
        'is_reported'         => 'boolean',
        'reported_at'         => 'datetime',
        'moderated_at'        => 'datetime',
        'verified_at'         => 'datetime',
        'report_resolved_at'  => 'datetime',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(\App\Models\School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}

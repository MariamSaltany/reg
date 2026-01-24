<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class School extends Model
{
    // ✅ Always include logo (full URL) in JSON responses
    protected $appends = ['logo'];

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'email',
        'phone',
        'address',
        'area',
        'category',
        'level',
        'president_name',
        'fees_range',
        'gender_type',
        'curriculum',
        'admin_user_id',
    ];

    /**
     * ✅ Logo accessor
     */
    public function getLogoAttribute(): string
    {
        if ($this->logo_path) {
            return asset('storage/' . $this->logo_path);
        }

        return asset('images/default-school-logo.png');
    }

    /**
     * ✅ IMPORTANT:
     * We DO NOT override getRouteKeyName() anymore.
     *
     * Public routes already use {school:slug} explicitly:
     * /schools/{school:slug}
     *
     * Admin routes should use ID so CRUD works correctly.
     */

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(SchoolPhoto::class);
    }

    public function reviewers(): HasManyThrough
    {
        return $this->hasManyThrough(
            User::class,
            Review::class,
            'school_id',
            'id',
            'id',
            'user_id'
        );
    }
}

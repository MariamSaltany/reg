<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
<<<<<<< HEAD
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;// Added for URL generation
use Spatie\MediaLibrary\MediaCollections\Models\Media;
=======
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002


class School extends Model implements HasMedia
{
<<<<<<< HEAD
    use InteractsWithMedia;
    // ✅ 1. Tell Laravel to always include the 'logo' and 'avg_rating' in JSON
    // protected $appends = ['logo'];
=======
    // ✅ Always include logo (full URL) in JSON responses
    protected $appends = ['logo'];
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002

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

<<<<<<< HEAD

public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->singleFile() 
            ->useFallbackUrl(asset('https://unsplash.com/photos/a-classroom-filled-with-desks-and-chairs-next-to-a-large-window-MT4WtqNuFkE'));

        $this->addMediaCollection('photos');
    }


    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->sharpen(10)
            ->nonQueued(); 
    }


    public function getLogoAttribute(): string
    {
        return $this->getFirstMediaUrl('logo') ?: asset('images/default-school-logo.png');
=======
    /**
     * ✅ Logo accessor
     */
    public function getLogoAttribute(): string
    {
        if ($this->logo_path) {
            return asset('storage/' . $this->logo_path);
        }

        return asset('images/default-school-logo.png');
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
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
<<<<<<< HEAD
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
protected static function boot()
    {
        parent::boot();

        static::creating(function ($school) {
            if (empty($school->slug)) {
                $school->slug = Str::slug($school->name);
            }
        });
    }
=======
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002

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

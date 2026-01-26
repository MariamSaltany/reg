<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;// Added for URL generation
use Spatie\MediaLibrary\MediaCollections\Models\Media;


class School extends Model implements HasMedia
{
    use InteractsWithMedia;
    // ✅ 1. Tell Laravel to always include the 'logo' and 'avg_rating' in JSON
    // protected $appends = ['logo'];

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
    }

    /**
     * Use slug for route model binding
     */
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

    /**
     * School admin (User)
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_user_id');
    }

    /**
     * All reviews for this school
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Approved reviews only
     */
    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)
            ->where('status', 'approved');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(SchoolPhoto::class);
    }

    /**
     * Parents who reviewed this school
     */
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

<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SchoolController extends Controller
{
    /**
     * Search page - returns JSON for React
     */
    public function index(Request $request): JsonResponse
    {
        $schools = School::query()
            ->with(['media']) 
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->q . '%');
            })
            ->when($request->filled('area'), fn($q) => $q->where('area', $request->area))
            ->when($request->filled('category'), fn($q) => $q->where('category', $request->category))
            ->when($request->filled('level'), fn($q) => $q->where('level', $request->level))
            ->orderBy('name')
            ->get()
            ->map(fn($school) => [
                'id'       => $school->id,
                'name'     => $school->name,
                'slug'     => $school->slug,
                'area'     => $school->area,
                'category' => $school->category,
                'level'    => $school->level,
                'logo'     => $school->logo, 
            ]);

        $filters = [
            'areas'      => School::distinct()->orderBy('area')->pluck('area'),
            'categories' => School::distinct()->orderBy('category')->pluck('category'),
            'levels'     => School::distinct()->orderBy('level')->pluck('level'),
        ];

        return response()->json([
            'schools' => $schools,
            'filters' => $filters,
            'meta'    => $request->only(['q', 'area', 'category', 'level']),
        ]);
    }

    /**
     * School profile page
     */
    public function show(School $school): JsonResponse
    {
<<<<<<< HEAD
        $school->load([
            'media', 
            'reviews' => function ($query) {
                $query->where('status', 'approved')
                    ->with('user:id,name')
                    ->latest();
            }
        ]);

        $avg = $school->reviews->avg('overall_rating');

        return response()->json([
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'logo' => $school->logo,
                'details' => $school->makeHidden(['media']), 
                'gallery' => $school->getMedia('photos')->map(fn($media) => [
                    'id' => $media->id,
                    'url' => $media->getUrl(),
                    'thumb' => $media->getUrl('thumb'), 
                ]),
            ],
            'approvedReviews' => $school->reviews,
=======
        // Load relationships
        $school->load(['photos']);

        // Return only safe fields for public display
        $approvedReviews = $school->reviews()
            ->where('status', 'approved')
            ->select('id', 'school_id', 'overall_rating', 'comment', 'created_at')
            ->latest()
            ->get();

        // Calculate average rating from approved reviews
        $avg = $approvedReviews->avg('overall_rating');

        return response()->json([
            'school' => $school,
            'approvedReviews' => $approvedReviews,
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
            'avgRating' => round((float)$avg, 1),
        ]);
    }

    /**
     * Get photos for a school
     */
    public function photos(School $school): JsonResponse
    {
        $photos = $school->getMedia('photos')->map(fn($media) => [
            'id' => $media->id,
            'url' => $media->getUrl(),
            'thumb' => $media->getUrl('thumb'),
            'name' => $media->file_name,
        ]);

        return response()->json(['photos' => $photos]);
    }
}

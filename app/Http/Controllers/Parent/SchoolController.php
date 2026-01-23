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
        $q = trim((string) $request->query('q', ''));
        $area = trim((string) $request->query('area', ''));
        $category = trim((string) $request->query('category', ''));
        $level = trim((string) $request->query('level', ''));

        $query = School::query();

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }
        if ($area !== '') {
            $query->where('area', $area);
        }
        if ($category !== '') {
            $query->where('category', $category);
        }
        if ($level !== '') {
            $query->where('level', $level);
        }

        $schools = $query->orderBy('name')->get();

        // Dropdown options
        $areas = School::distinct()->orderBy('area')->pluck('area');
        $categories = School::distinct()->orderBy('category')->pluck('category');
        $levels = School::distinct()->orderBy('level')->pluck('level');

        // ✅ RETURN JSON FOR REACT
        return response()->json([
            'schools' => $schools,
            'filters' => [
                'areas' => $areas,
                'categories' => $categories,
                'levels' => $levels
            ],
            'meta' => [
                'query' => $q,
                'current_area' => $area,
                'current_category' => $category,
                'current_level' => $level,
            ]
        ]);
    }

    /**
     * School profile page
     */
    public function show(School $school): JsonResponse
    {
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
            'avgRating' => round((float)$avg, 1),
        ]);
    }
}

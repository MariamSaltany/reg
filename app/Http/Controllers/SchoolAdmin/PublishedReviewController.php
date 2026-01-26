<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class PublishedReviewController extends Controller
{
    public function index(): JsonResponse
    {
        $school = auth()->user()->adminSchool;
        abort_unless($school, 403);

        // ✅ ONLY approved reviews (published)
        // ✅ Return ONLY what school admin should see in this tab
        $reviews = Review::query()
            ->where('school_id', $school->id)
            ->where('status', 'approved')
            ->latest()
            ->get([
                'id',
                'school_id',
                'overall_rating',
                'comment',
                'status',
                'created_at',
                'is_reported',
                'report_status',
            ]);

        return response()->json([
            'reviews' => $reviews
        ]);
    }
}

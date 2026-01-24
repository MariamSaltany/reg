<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function index(): JsonResponse
    {
        $reportedReviews = Review::with(['school', 'reporter'])
            ->where('is_reported', true)
            ->where(function ($q) {
                // ✅ accept old reports (NULL) + new reports (pending)
                $q->whereNull('report_status')
                  ->orWhere('report_status', 'pending');
            })
            ->latest('reported_at')
            ->get();

        return response()->json([
            'reports' => $reportedReviews
        ]);
    }

    /**
     * Admin decides the report is INVALID (review stays)
     */
    public function resolveInvalid(Review $review): JsonResponse
    {
        $review->update([
            'is_reported'        => false,
            'report_status'      => 'resolved_invalid',
            'report_resolved_at' => now(),
            'report_resolved_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Report dismissed. Review remains active.'
        ]);
    }

    /**
     * Admin decides the report is VALID (review is deleted)
     */
    public function resolveValid(Review $review): JsonResponse
    {
        // mark resolved then delete
        $review->update([
            'report_status'      => 'resolved_valid',
            'report_resolved_at' => now(),
            'report_resolved_by' => auth()->id(),
        ]);

        $review->delete();

        return response()->json([
            'message' => 'Report resolved. Review has been deleted.'
        ]);
    }
}


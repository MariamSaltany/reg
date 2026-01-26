<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;

use App\Http\Controllers\Parent\SchoolController;
use App\Http\Controllers\Parent\ReviewController;
use App\Http\Controllers\Parent\ReviewReportController as ParentReviewReportController;

use App\Http\Controllers\SchoolAdmin\SchoolProfileController;
use App\Http\Controllers\SchoolAdmin\SchoolPhotoController;
use App\Http\Controllers\SchoolAdmin\ReviewApprovalController;
use App\Http\Controllers\SchoolAdmin\ReviewReportController as SchoolAdminReviewReportController;

use App\Http\Controllers\Admin\SchoolManagementController;
use App\Http\Controllers\Admin\ReviewModerationController;
use App\Http\Controllers\Admin\ReportController;

// --- PUBLIC ROUTES ---
Route::post('/register', [RegisteredUserController::class, 'store']);
Route::post('/login', [AuthenticatedSessionController::class, 'store']);
Route::get('/schools', [SchoolController::class, 'index']);
Route::get('/schools/{school:slug}', [SchoolController::class, 'show']);
Route::get('/schools/{school:slug}/photos', [SchoolController::class, 'photos']);

// --- PROTECTED ROUTES (Requires Token) ---
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);

    Route::get('/user', function (Request $request) {
        return $request->user()->load('adminSchool');
    });

    // --- PARENT ACCESS ---
    Route::middleware('role:parent')->group(function () {
        Route::post('/schools/{school:slug}/reviews', [ReviewController::class, 'store']);
        Route::get('/my-reviews', [ReviewController::class, 'myReviews']);
        Route::post('/reviews/{review}/report', [ParentReviewReportController::class, 'store']);
    });

    // --- SCHOOL ADMIN ACCESS ---
    Route::middleware('role:school_admin')->prefix('school-admin')->group(function () {

        Route::match(['patch', 'post'], '/profile', [SchoolProfileController::class, 'update']);
        Route::get('/profile', [SchoolProfileController::class, 'edit']);

        Route::get('/photos', [SchoolPhotoController::class, 'index']);
        Route::post('/photos', [SchoolPhotoController::class, 'store']);
        Route::delete('/photos/{photo}', [SchoolPhotoController::class, 'destroy']);

        Route::get('/reviews', [ReviewApprovalController::class, 'index']);
        Route::post('/reviews/{review}/approve', [ReviewApprovalController::class, 'approve']);
        Route::post('/reviews/{review}/reject', [ReviewApprovalController::class, 'reject']);
<<<<<<< HEAD
        Route::post('/reviews/{review}/report', [ReviewReportController::class, 'store']);
        Route::get('/published-reviews', [ReviewApprovalController::class, 'published']);
=======

        Route::post('/reviews/{review}/report', [SchoolAdminReviewReportController::class, 'store']);

        Route::get('/published-reviews', function () {
            $school = auth()->user()->adminSchool;
            abort_unless($school, 403);

            return \App\Models\Review::query()
                ->where('school_id', $school->id)
                ->where('status', 'approved')
                ->latest()
                ->get(['id', 'school_id', 'overall_rating', 'comment', 'created_at', 'is_reported']);
        });
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
    });

    // --- SUPER ADMIN ACCESS ---
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {

        Route::get('/moderation', [ReviewModerationController::class, 'index']);
        Route::post('/reviews/{review}/approve', [ReviewModerationController::class, 'approve']);
        Route::post('/reviews/{review}/reject', [ReviewModerationController::class, 'reject']);

        Route::get('/reports', [ReportController::class, 'index']);
        Route::post('/reports/{review}/dismiss', [ReportController::class, 'resolveInvalid']);
        Route::post('/reports/{review}/delete', [ReportController::class, 'resolveValid']);

        // ✅ Schools CRUD
        Route::apiResource('schools', SchoolManagementController::class);
        Route::get('schools/{slug}', [SchoolManagementController::class, 'show'])->name('schools.show');
        Route::post('/schools/{school}/assign-admin', [SchoolManagementController::class, 'assignAdmin']);
<<<<<<< HEAD
=======

        // ✅ NEW: list school admins for dropdown
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        Route::get('/school-admins', [SchoolManagementController::class, 'schoolAdmins']);
    });
});

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolPhoto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolManagementController extends Controller
{
    /**
     * List schools (paginated) with admin relation
     */
     public function index(): JsonResponse
    {
        $schools = School::with(['admin', 'media'])
            ->latest()
            ->paginate(15)
            ->through(fn($school) => [
                'id' => $school->id,
                'name' => $school->name,
                'slug' => $school->slug,
                'area' => $school->area,
                'logo' => $school->logo,
                'admin' => $school->admin ? $school->admin->name : 'Unassigned',
                'created_at' => $school->created_at->format('Y-m-d'),
            ]);

        return response()->json($schools);
    }

    /**
     * Store school, logo, and multiple gallery photos.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'area'        => ['required', 'string', 'max:255'],
            'category'    => ['required', 'string', 'max:255'],
            'level'       => ['required', 'string', 'max:255'],
            'gender_type' => ['required', 'in:boys,girls,mixed'],
            'logo'        => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'photos'      => ['nullable', 'array'],
            'photos.*'    => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // 5MB per gallery image
        ]);

        $data['slug'] = $this->generateUniqueSlug($data['name']);
        $school = School::create($data);

        if ($request->hasFile('logo')) {
            $school->addMediaFromRequest('logo')->toMediaCollection('logo');
        }

        if ($request->file('photos')) {
            foreach ($request->file('photos') as $file) {
                $school->addMedia($file)->toMediaCollection('photos');
            }
        }

        return response()->json([
            'message' => __('School created with gallery.'),
            'school' => $school->load('media')
        ], 201);
    }

    /**
     * Show school with full gallery.
     */
    public function show(School $school): JsonResponse
    {
        $school->load(['admin', 'media']);

        return response()->json([
            'school' => $school,
            'logo_url' => $school->logo,
            'gallery' => $school->getMedia('photos')->map(fn($media) => [
                'id' => $media->id,
                'url' => $media->getUrl(),
                'thumb' => $media->getUrl('thumb'),
                'name' => $media->file_name
            ])
        ]);
    }

    /**
     * Update school details, logo, and add new photos to gallery.
     */
    public function update(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'area'        => ['required', 'string', 'max:255'],
            'category'    => ['required', 'string', 'max:255'],
            'level'       => ['required', 'string', 'max:255'],
            'gender_type' => ['required', 'in:boys,girls,mixed'],
            'email'       => ['nullable', 'email', 'max:255'],
            'phone'       => ['nullable', 'string', 'max:20'],
            'address'     => ['nullable', 'string', 'max:255'],
            'president_name' => ['nullable', 'string', 'max:255'],
            'fees_range'  => ['nullable', 'string', 'max:255'],
            'curriculum'  => ['nullable', 'string', 'max:255'],
            'logo'        => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'photos'      => ['nullable', 'array'],
            'photos.*'    => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);

        if ($data['name'] !== $school->name) {
            $data['slug'] = $this->generateUniqueSlug($data['name']);
        }

        $school->update($data);

        if ($request->hasFile('logo')) {
            $school->clearMediaCollection('logo');
            $school->addMediaFromRequest('logo')->toMediaCollection('logo');
        }

        if ($request->file('photos')) {
            $school->clearMediaCollection('photos');
            foreach ($request->file('photos') as $file) {
                $school->addMedia($file)->toMediaCollection('photos');
            }
        }

        return response()->json([
            'message' => __('School updated.'),
            'school' => $school->fresh('media')
        ]);
    }

    /**
     * Delete a school and all its associated data.
     */
    public function destroy(School $school): JsonResponse
    {
        $schoolName = $school->name;

        // Delete the school (reviews will cascade delete due to foreign key constraint)
        $school->delete();

        return response()->json([
            'message' => __('School ":name" and all associated data deleted successfully.', ['name' => $schoolName])
        ]);
    }

    private function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $count = 2;
        while (School::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count++;
        }
        return $slug;
    }

    /**
     * Assign an admin to a school.
     */
    public function assignAdmin(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'existing_admin_id' => ['nullable', 'exists:users,id'],
            'new_admin_name' => ['nullable', 'string', 'max:255'],
            'new_admin_email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'new_admin_password' => ['nullable', 'string', 'min:8'],
        ]);

        $admin = null;

        // 1. Logic for existing admin
        if (!empty($data['existing_admin_id'])) {
            $admin = User::findOrFail($data['existing_admin_id']);
        }
        // 2. Logic for creating new admin
        elseif (!empty($data['new_admin_email'])) {
            $admin = User::create([
                'name' => $data['new_admin_name'],
                'email' => $data['new_admin_email'],
                'password' => Hash::make($data['new_admin_password']),
                'role' => 'school_admin',
                'terms_accepted' => true,
            ]);
        }

        if (!$admin) {
            return response()->json(['error' => 'No admin provided'], 422);
        }

        $school->update(['admin_user_id' => $admin->id]);

        return response()->json([
            'message' => __('Admin assigned successfully.'),
            'school' => $school->load('admin')
        ]);
    }

    /**
     * Get list of school admins for assignment
     */
    public function schoolAdmins(): JsonResponse
    {
        $admins = User::where('role', 'school_admin')
            ->with('adminSchool:id,name')
            ->select('id', 'name', 'email')
            ->get()
            ->map(function ($admin) {
                return [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'adminSchool' => $admin->adminSchool,
                ];
            });

        return response()->json(['admins' => $admins]);
    }

}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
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
<<<<<<< HEAD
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
=======
        $schools = School::with(['admin:id,name,email,role'])
            ->latest()
            ->paginate(10);
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002

        return response()->json($schools);
    }

    /**
<<<<<<< HEAD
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
=======
     * List school admin users for dropdown
     * ✅ includes whether admin is already assigned to a school
     */
    public function schoolAdmins(): JsonResponse
    {
        $admins = User::query()
            ->where('role', 'school_admin')
            ->with(['adminSchool:id,admin_user_id,name']) // to check assigned
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'role']);

        return response()->json([
            'admins' => $admins,
        ]);
    }

    /**
     * Create a school
     */
    public function store(Request $request): JsonResponse
    {
        $data = $this->validateSchool($request, isUpdate: false);

        // unique slug
        $baseSlug = Str::slug($data['name']);
        $slug = $baseSlug;
        $i = 2;

        while (School::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i;
            $i++;
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        }

        if ($request->file('photos')) {
            foreach ($request->file('photos') as $file) {
                $school->addMedia($file)->toMediaCollection('photos');
            }
        }

        return response()->json([
<<<<<<< HEAD
            'message' => __('School created with gallery.'),
            'school' => $school->load('media')
=======
            'message' => __('School created.'),
            'school'  => $school->load('admin:id,name,email,role'),
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        ], 201);
    }

    /**
<<<<<<< HEAD
     * Show school with full gallery.
=======
     * Show single school
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
     */
    public function show($slug): JsonResponse
    {
<<<<<<< HEAD
        $school = School::with(['admin', 'media'])->where('slug', $slug)->first();

        if (!$school) {
            return response()->json(['message' => 'School not found. It may have been deleted.'], 404);
        }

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
            'name'     => ['required', 'string', 'max:255'],
            'area'     => ['required', 'string'],
            'logo'     => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'photos'   => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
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

=======
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        return response()->json([
            'school' => $school->load('admin:id,name,email,role'),
        ]);
    }

    /**
<<<<<<< HEAD
     * Get list of school admins for assignment
=======
     * Update school
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
     */
    public function schoolAdmins(): JsonResponse
    {
<<<<<<< HEAD
        $admins = User::where('role', 'school_admin')->select('id', 'name', 'email')->get();

        return response()->json(['admins' => $admins]);
    }

=======
        $data = $this->validateSchool($request, isUpdate: true);

        // If name changed, update slug safely (keep unique)
        if (isset($data['name']) && $data['name'] !== $school->name) {
            $baseSlug = Str::slug($data['name']);
            $slug = $baseSlug;
            $i = 2;

            while (School::where('slug', $slug)->where('id', '!=', $school->id)->exists()) {
                $slug = $baseSlug . '-' . $i;
                $i++;
            }

            $data['slug'] = $slug;
        }

        $school->update($data);

        return response()->json([
            'message' => __('School updated successfully.'),
            'school'  => $school->load('admin:id,name,email,role'),
        ]);
    }

    /**
     * Delete school
     */
    public function destroy(School $school): JsonResponse
    {
        $school->delete();

        return response()->json([
            'message' => __('School deleted successfully.'),
        ]);
    }

    /**
     * Assign admin to school
     * - existing_admin_id OR create new admin
     */
    public function assignAdmin(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'existing_admin_id'   => ['nullable', 'integer', 'exists:users,id'],
            'new_admin_name'      => ['nullable', 'string', 'max:255'],
            'new_admin_email'     => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'new_admin_password'  => ['nullable', 'string', 'min:8'],
        ]);

        $admin = null;

        // A) existing admin
        if (!empty($data['existing_admin_id'])) {
            $admin = User::findOrFail($data['existing_admin_id']);

            if ($admin->role !== 'school_admin') {
                return response()->json(['message' => 'Selected user is not a school admin.'], 422);
            }
        }
        // B) create new admin
        elseif (!empty($data['new_admin_email'])) {
            if (empty($data['new_admin_name']) || empty($data['new_admin_password'])) {
                return response()->json(['message' => 'New admin name and password are required.'], 422);
            }

            $admin = User::create([
                'name'           => $data['new_admin_name'],
                'email'          => $data['new_admin_email'],
                'password'       => Hash::make($data['new_admin_password']),
                'role'           => 'school_admin',
                'terms_accepted' => true,
            ]);
        }

        if (!$admin) {
            return response()->json(['message' => 'No admin provided.'], 422);
        }

        // ✅ Prevent assigning an admin that already manages another school (best practice)
        $already = $admin->adminSchool;
        if ($already && (int)$already->id !== (int)$school->id) {
            return response()->json([
                'message' => "This admin is already assigned to school: {$already->name}.",
            ], 422);
        }

        $school->update(['admin_user_id' => $admin->id]);

        return response()->json([
            'message' => __('Admin assigned successfully.'),
            'school'  => $school->load('admin:id,name,email,role'),
        ]);
    }

    /**
     * Shared validation rules
     */
    private function validateSchool(Request $request, bool $isUpdate): array
    {
        $rules = [
            'name'           => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'email'          => ['nullable', 'email', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'address'        => ['nullable', 'string', 'max:255'],
            'area'           => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'category'       => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'level'          => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'gender_type'    => [$isUpdate ? 'sometimes' : 'required', 'in:boys,girls,mixed'],
            'president_name' => ['nullable', 'string', 'max:255'],
            'fees_range'     => ['nullable', 'string', 'max:255'],
            'curriculum'     => ['nullable', 'string', 'max:255'],
        ];

        return $request->validate($rules);
    }
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
}

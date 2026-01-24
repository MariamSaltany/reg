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
        $schools = School::with(['admin:id,name,email,role'])
            ->latest()
            ->paginate(10);

        return response()->json($schools);
    }

    /**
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
        }

        $school = School::create(array_merge($data, [
            'slug' => $slug,
            'admin_user_id' => null,
        ]));

        return response()->json([
            'message' => __('School created.'),
            'school'  => $school->load('admin:id,name,email,role'),
        ], 201);
    }

    /**
     * Show single school
     */
    public function show(School $school): JsonResponse
    {
        return response()->json([
            'school' => $school->load('admin:id,name,email,role'),
        ]);
    }

    /**
     * Update school
     */
    public function update(Request $request, School $school): JsonResponse
    {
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
}

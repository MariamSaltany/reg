<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
<<<<<<< HEAD
use Spatie\MediaLibrary\MediaCollections\Models\Media;
=======
use Illuminate\Support\Facades\Storage;
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002

class SchoolPhotoController extends Controller
{
    /**
     * Get all photos for the school admin's gallery.
     */
    public function index(): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (! $school) {
            return response()->json(['message' => 'No school assigned.'], 403);
        }

<<<<<<< HEAD
        $photos = $school->getMedia('photos')->map(fn($media) => [
            'id'   => $media->id,
            'url'  => $media->getUrl(),
            'thumb'=> $media->getUrl('thumb'), 
            'name' => $media->file_name,
            'size' => $media->human_readable_size,
=======
        $photos = $school->photos()->latest()->get();

        return response()->json([
            'photos' => $photos,
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        ]);

        return response()->json(['photos' => $photos]);
    }

    /**
     * Upload photos via React.
     */
    public function store(Request $request): JsonResponse
    {
        $school = auth()->user()->adminSchool;

        if (! $school) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'photos'   => ['required', 'array', 'min:1'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'], 
        ]);

        $uploadedMedia = [];

        foreach ($request->file('photos') as $file) {
            $media = $school->addMedia($file)
                ->toMediaCollection('photos');

<<<<<<< HEAD
            $uploadedMedia[] = [
                'id'  => $media->id,
                'url' => $media->getUrl(),
            ];
=======
            $photo = $school->photos()->create([
                'file_path' => $path,
            ]);

            $savedPhotos[] = $photo;
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        }

        return response()->json([
            'message' => __('Photos uploaded successfully.'),
<<<<<<< HEAD
            'photos'  => $uploadedMedia
=======
            'photos'  => $savedPhotos,
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002
        ], 201);
    }

    /**
     * Delete a photo.
     */
    public function destroy(int $id): JsonResponse
    {
        $school = auth()->user()->adminSchool;
        
        $media = Media::findOrFail($id);

<<<<<<< HEAD
        if (!$school || $media->model_id !== $school->id || $media->model_type !== get_class($school)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $media->delete();
=======
        if (! $school || $photo->school_id !== $school->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($photo->file_path && Storage::disk('public')->exists($photo->file_path)) {
            Storage::disk('public')->delete($photo->file_path);
        }

        $photo->delete();
>>>>>>> 7ea6e2bd3bc0697fe84c021907c2b8bc7f7a4002

        return response()->json([
            'message' => __('Photo deleted successfully.'),
        ]);
    }
}
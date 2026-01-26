<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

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

        $photos = $school->getMedia('photos')->map(fn($media) => [
            'id'   => $media->id,
            'url'  => $media->getUrl(),
            'thumb'=> $media->getUrl('thumb'),
            'name' => $media->file_name,
            'size' => $media->human_readable_size,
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

            $uploadedMedia[] = [
                'id'  => $media->id,
                'url' => $media->getUrl(),
            ];
        }

        return response()->json([
            'message' => __('Photos uploaded successfully.'),
            'photos'  => $uploadedMedia
        ], 201);
    }

    /**
     * Delete a photo.
     */
    public function destroy(int $id): JsonResponse
    {
        $school = auth()->user()->adminSchool;
        
        $media = Media::findOrFail($id);

        if (!$school || $media->model_id !== $school->id || $media->model_type !== get_class($school)) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $media->delete();

        return response()->json([
            'message' => __('Photo deleted successfully.'),
        ]);
    }
}
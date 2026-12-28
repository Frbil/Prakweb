<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class CreatorMediaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return MediaResource::collection(
            Media::with('creator')->where('user_id', auth('api')->id())->latest()->paginate(15)
        );
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->safe()->only(['title', 'description', 'type', 'genre', 'year', 'is_available']);
        $data['user_id'] = auth('api')->id();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data)->load('creator');

        return (new MediaResource($media))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Media $media): MediaResource
    {
        abort_unless($media->user_id === auth('api')->id(), Response::HTTP_NOT_FOUND);

        return new MediaResource($media->load('creator'));
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        abort_unless($media->user_id === auth('api')->id(), Response::HTTP_NOT_FOUND);

        $data = $request->safe()->only(['title', 'description', 'type', 'genre', 'year', 'is_available']);
        $oldThumbnailPath = $media->thumbnail_path;

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media->update($data);

        if (isset($data['thumbnail_path']) && $oldThumbnailPath) {
            Storage::disk('public')->delete($oldThumbnailPath);
        }

        return new MediaResource($media->refresh()->load('creator'));
    }

    public function destroy(Media $media): Response
    {
        abort_unless($media->user_id === auth('api')->id(), Response::HTTP_NOT_FOUND);

        if ($media->thumbnail_path) {
            Storage::disk('public')->delete($media->thumbnail_path);
        }

        $media->delete();

        return response()->noContent();
    }
}

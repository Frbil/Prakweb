<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'genre' => ['sometimes', 'string', 'max:100'],
            'available' => ['sometimes', 'in:true,false,1,0'],
        ]);

        $media = Media::query()
            ->when(
                $validated['search'] ?? null,
                fn (Builder $query, string $search) => $query->where('title', 'like', "%{$search}%")
            )
            ->when(
                $validated['genre'] ?? null,
                fn (Builder $query, string $genre) => $query->where('genre', $genre)
            )
            ->when(
                array_key_exists('available', $validated),
                fn (Builder $query) => $query->where('is_available', $request->boolean('available'))
            )
            ->orderBy('title')
            ->get();

        return MediaResource::collection($media);
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return MediaResource::make($media)->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Media $media): MediaResource
    {
        return MediaResource::make($media->load('users:id,name'));
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return MediaResource::make($media->refresh());
    }

    public function destroy(Media $media): Response
    {
        $media->delete();

        return response()->noContent();
    }
}

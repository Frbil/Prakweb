<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCollectionRequest;
use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class CollectionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CollectionResource::collection(
            Collection::where('user_id', auth('api')->id())->with('media')->latest()->paginate(15)
        );
    }

    public function store(StoreCollectionRequest $request): JsonResponse
    {
        $collection = Collection::create([
            ...$request->validated(),
            'user_id' => auth('api')->id(),
        ]);

        return (new CollectionResource($collection))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Collection $collection): CollectionResource
    {
        $this->ensureOwner($collection);

        return new CollectionResource($collection->load('media.creator'));
    }

    public function addMedia(Collection $collection, Media $media): JsonResponse
    {
        $this->ensureOwner($collection);
        if ($conflict = $this->conflict($collection, $media)) {
            return $conflict;
        }

        $collection->media()->attach($media->id);

        return response()->json([
            'message' => 'Media added to collection.',
            'collection' => new CollectionResource($collection->load('media.creator')),
        ]);
    }

    public function removeMedia(Collection $collection, Media $media): JsonResponse
    {
        $this->ensureOwner($collection);
        $removed = $collection->media()->detach($media->id);

        if ($removed === 0) {
            return response()->json(['message' => 'Media is not in this collection.'], Response::HTTP_NOT_FOUND);
        }

        return response()->json(['message' => 'Media removed from collection.']);
    }

    private function conflict(Collection $collection, Media $media): ?JsonResponse
    {
        $message = match (true) {
            ! $media->is_available => 'Media tidak tersedia untuk ditambahkan.',
            $collection->media()->whereKey($media->id)->exists() => 'Media sudah ada di koleksi pengguna.',
            default => null,
        };

        return $message ? response()->json(['message' => $message], Response::HTTP_CONFLICT) : null;
    }

    private function ensureOwner(Collection $collection): void
    {
        abort_unless($collection->user_id === auth('api')->id(), Response::HTTP_NOT_FOUND);
    }
}

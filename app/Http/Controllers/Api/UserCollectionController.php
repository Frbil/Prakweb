<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class UserCollectionController extends Controller
{
    public function index(User $user): AnonymousResourceCollection
    {
        return MediaResource::collection($user->collection()->orderBy('title')->get());
    }

    public function attach(User $user, Media $media): JsonResponse
    {
        if (! $media->is_available) {
            return response()->json(['message' => 'Media tidak tersedia untuk ditambahkan.'], Response::HTTP_CONFLICT);
        }

        if ($user->collection()->whereKey($media->getKey())->exists()) {
            return response()->json(['message' => 'Media sudah ada di koleksi pengguna.'], Response::HTTP_CONFLICT);
        }

        $user->collection()->attach($media->getKey());

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi.',
            'media' => MediaResource::make($media)->resolve(),
        ], Response::HTTP_CREATED);
    }

    public function detach(User $user, Media $media): Response
    {
        if ($user->collection()->detach($media->getKey()) === 0) {
            return response()->json(['message' => 'Media tidak ditemukan dalam koleksi pengguna.'], Response::HTTP_NOT_FOUND);
        }

        return response()->noContent();
    }
}

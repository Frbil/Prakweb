<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Collection;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

// Endpoint seperti Modul 4. Memakai koleksi utama (pertama) milik user.
class UserCollectionController extends Controller
{
    public function index(User $user): AnonymousResourceCollection
    {
        $collection = $this->main($user);

        return MediaResource::collection($collection ? $collection->media()->orderBy('title')->get() : collect());
    }

    public function attach(User $user, Media $media): JsonResponse
    {
        if (! $media->is_available) {
            return response()->json(['message' => 'Media tidak tersedia untuk ditambahkan.'], Response::HTTP_CONFLICT);
        }

        $collection = $this->main($user) ?? $user->collections()->create(['name' => 'Koleksi Saya']);

        if ($collection->media()->whereKey($media->id)->exists()) {
            return response()->json(['message' => 'Media sudah ada di koleksi pengguna.'], Response::HTTP_CONFLICT);
        }

        $collection->media()->attach($media->id);

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi.',
            'media' => MediaResource::make($media)->resolve(),
        ], Response::HTTP_CREATED);
    }

    public function detach(User $user, Media $media): Response
    {
        if (! $this->main($user)?->media()->detach($media->id)) {
            return response()->json(['message' => 'Media tidak ditemukan dalam koleksi pengguna.'], Response::HTTP_NOT_FOUND);
        }

        return response()->noContent();
    }

    private function main(User $user): ?Collection
    {
        abort_unless($user->id === auth('api')->id(), Response::HTTP_FORBIDDEN);

        return $user->collections()->orderBy('id')->first();
    }
}

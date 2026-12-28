<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::with('creator')
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$request->string('search').'%'))
            ->when($request->filled('genre'), fn ($q) => $q->where('genre', $request->string('genre')))
            ->when($request->filled('available'), fn ($q) => $q->where('is_available', $request->boolean('available')));

        return MediaResource::collection($query->latest()->paginate(15)->withQueryString());
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('creator'));
    }
}

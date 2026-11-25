<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_crud_and_title_search_work(): void
    {
        $response = $this->postJson('/api/media', [
            'title' => 'Attack on Titan',
            'type' => 'anime',
            'genre' => 'Action',
            'year' => 2013,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Attack on Titan');

        $mediaId = $response->json('data.id');

        $this->getJson("/api/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.users', []);

        $this->getJson('/api/media?search=attack')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Attack on Titan');

        $this->getJson('/api/media?genre=Action&available=true')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Attack on Titan');

        $this->putJson("/api/media/{$mediaId}", [
            'title' => 'Attack on Titan',
            'type' => 'anime',
            'genre' => 'Fantasy',
            'year' => 2013,
        ])
            ->assertOk()
            ->assertJsonPath('data.genre', 'Fantasy');

        $this->deleteJson("/api/media/{$mediaId}")->assertNoContent();
        $this->getJson("/api/media/{$mediaId}")->assertNotFound();
    }

    public function test_media_validation_rejects_duplicate_titles_with_422(): void
    {
        $existing = $this->createMedia(['title' => 'Frieren']);
        $other = $this->createMedia(['title' => 'One Piece', 'type' => 'manga', 'genre' => 'Adventure', 'year' => 1997]);

        $this->postJson('/api/media', [
            'title' => 'Frieren',
            'type' => 'anime',
            'genre' => 'Fantasy',
            'year' => 2023,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->postJson('/api/media', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type', 'genre', 'year']);

        $this->patchJson("/api/media/{$other->id}", ['title' => 'Frieren'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $this->patchJson("/api/media/{$existing->id}", ['title' => 'Frieren'])
            ->assertOk();
    }

    public function test_users_can_attach_view_and_remove_media_from_their_collection(): void
    {
        $user = User::factory()->create();
        $media = $this->createMedia();

        $this->postJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertCreated()
            ->assertJsonPath('media.title', 'Frieren');

        $this->getJson("/api/users/{$user->id}/collection")
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Frieren');

        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.users.0.name', $user->name);

        $this->postJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertConflict();

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertNoContent();

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertNotFound();
    }

    public function test_unavailable_media_cannot_be_added_to_a_collection(): void
    {
        $user = User::factory()->create();
        $media = $this->createMedia(['is_available' => false]);

        $this->postJson("/api/users/{$user->id}/collection/{$media->id}")
            ->assertConflict();
    }

    private function createMedia(array $attributes = []): Media
    {
        return Media::create(array_merge([
            'title' => 'Frieren',
            'type' => 'anime',
            'genre' => 'Fantasy',
            'year' => 2023,
            'is_available' => true,
        ], $attributes));
    }
}

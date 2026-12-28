<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_always_creates_a_user_role(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Regular User',
            'email' => 'user@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'creator',
        ])->assertCreated()
            ->assertJsonPath('user.role', 'user');
    }

    public function test_protected_api_route_returns_json_unauthorized_without_a_token(): void
    {
        $this->get('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_user_cannot_manage_creator_media(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.test',
            'password' => 'password123',
            'role' => 'user',
        ]);

        $this->actingAs($user, 'api')
            ->postJson('/api/creator/media', ['title' => 'Not allowed'])
            ->assertForbidden();
    }

    public function test_logout_invalidates_the_bearer_token(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.test',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $token = Auth::guard('api')->login($user);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk();

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized();
    }

    public function test_creator_thumbnail_must_be_an_image(): void
    {
        $creator = User::create([
            'name' => 'Creator',
            'email' => 'creator@example.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);

        $this->actingAs($creator, 'api')
            ->post('/api/creator/media', [
                'title' => 'Demo video',
                'thumbnail' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('thumbnail');
    }

    public function test_creator_can_create_and_view_their_media(): void
    {
        $creator = User::create([
            'name' => 'Creator',
            'email' => 'creator@example.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);

        $response = $this->actingAs($creator, 'api')
            ->postJson('/api/creator/media', [
                'title' => 'Demo video',
                'description' => 'A sample video.',
                'type' => 'anime',
                'genre' => 'Action',
                'year' => 2024,
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Demo video');

        $mediaId = $response->json('data.id');

        $this->getJson("/api/creator/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.id', $mediaId);
    }

    public function test_catalog_filters_and_collection_rules(): void
    {
        $user = User::create(['name' => 'U', 'email' => 'u@example.test', 'password' => 'password123', 'role' => 'user']);
        $other = User::create(['name' => 'O', 'email' => 'o@example.test', 'password' => 'password123', 'role' => 'user']);
        $open = Media::create(['user_id' => $user->id, 'title' => 'Frieren', 'genre' => 'Fantasy']);
        $closed = Media::create(['user_id' => $user->id, 'title' => 'Closed', 'genre' => 'Action', 'is_available' => false]);

        $this->getJson('/api/media?search=frie&genre=Fantasy&available=true')->assertOk()->assertJsonCount(1, 'data');

        $base = "/api/users/{$user->id}/collection";
        $this->getJson($base)->assertUnauthorized();
        $this->actingAs($user, 'api');
        $this->postJson("{$base}/{$open->id}")->assertCreated();
        $this->postJson("{$base}/{$open->id}")->assertConflict();
        $this->postJson("{$base}/{$closed->id}")->assertConflict();
        $this->getJson($base)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/users/{$other->id}/collection")->assertForbidden();
        $this->deleteJson("{$base}/{$open->id}")->assertNoContent();
    }

    public function test_a_user_can_add_and_remove_media_from_their_collection(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.test',
            'password' => 'password123',
            'role' => 'user',
        ]);
        $creator = User::create([
            'name' => 'Creator',
            'email' => 'creator@example.test',
            'password' => 'password123',
            'role' => 'creator',
        ]);
        $collection = Collection::create(['user_id' => $user->id, 'name' => 'Favorites']);
        $media = Media::create(['user_id' => $creator->id, 'title' => 'Demo video']);

        $this->actingAs($user, 'api')
            ->postJson("/api/collections/{$collection->id}/media/{$media->id}")
            ->assertOk();

        $this->assertDatabaseHas('collection_media', [
            'collection_id' => $collection->id,
            'media_id' => $media->id,
        ]);

        $this->deleteJson("/api/collections/{$collection->id}/media/{$media->id}")
            ->assertOk();

        $this->assertDatabaseMissing('collection_media', [
            'collection_id' => $collection->id,
            'media_id' => $media->id,
        ]);
    }
}

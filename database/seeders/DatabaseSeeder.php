<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $alice = User::updateOrCreate(
            ['email' => 'alice@example.com'],
            ['name' => 'Alice', 'password' => Hash::make('password')]
        );
        User::updateOrCreate(
            ['email' => 'bob@example.com'],
            ['name' => 'Bob', 'password' => Hash::make('password')]
        );

        $mediaItems = [
            ['title' => 'Attack on Titan', 'type' => 'anime', 'genre' => 'Action', 'year' => 2013],
            ['title' => 'Frieren', 'type' => 'anime', 'genre' => 'Fantasy', 'year' => 2023],
            ['title' => 'Crash Landing on You', 'type' => 'drama', 'genre' => 'Romance', 'year' => 2019],
            ['title' => 'One Piece', 'type' => 'manga', 'genre' => 'Adventure', 'year' => 1997],
        ];

        foreach ($mediaItems as $attributes) {
            $media = Media::updateOrCreate(
                ['title' => $attributes['title']],
                $attributes + ['is_available' => true]
            );

            if ($media->title === 'Attack on Titan') {
                $alice->collection()->syncWithoutDetaching([$media->id]);
            }
        }
    }
}

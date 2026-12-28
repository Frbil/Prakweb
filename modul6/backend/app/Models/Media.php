<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    protected $fillable = [
        'title',
        'description',
        'thumbnail_path',
        'user_id',
        'type',
        'genre',
        'year',
        'is_available',
    ];

    protected $attributes = ['is_available' => true];

    protected function casts(): array
    {
        return ['year' => 'integer', 'is_available' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withTimestamps();
    }
}

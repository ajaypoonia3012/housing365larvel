<?php

namespace App\Cms\Models;

use App\Core\Concerns\HasAutoSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Casts\Attribute;

class BlogPost extends Model
{
    use HasAutoSlug;

    protected $guarded = [];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'tags' => 'array',
        'linkedin_posted_at' => 'datetime',
    ];

    public function topic(): HasOne
    {
        return $this->hasOne(BlogTopic::class, 'blog_post_id');
    }

    /**
     * Backward-compatible accessor for body/content
     */
    protected function body(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => $value ?? $attributes['content'] ?? null,
            set: fn ($value) => [
                'body' => $value,
                'content' => $value,
            ]
        );
    }

    /**
     * Backward-compatible accessor for content/body
     */
    protected function content(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => $value ?? $attributes['body'] ?? null,
            set: fn ($value) => [
                'content' => $value,
                'body' => $value,
            ]
        );
    }
}

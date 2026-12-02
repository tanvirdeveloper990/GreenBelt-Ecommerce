<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LandingPage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'status', 'publish_at', 'published_at', 'product_id', 'page_type', 'product_ids', 'generation_key', 'password',
        'draft_content', 'published_content', 'settings', 'published_settings', 'version', 'created_by', 'updated_by',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'draft_content' => 'array',
            'product_ids' => 'array',
            'published_content' => 'array',
            'settings' => 'array',
            'published_settings' => 'array',
            'publish_at' => 'datetime',
            'published_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(LandingPageRevision::class)->latest('id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Live on the public URL: published, or scheduled and the time has come. */
    public function isLive(): bool
    {
        return $this->published_content && ($this->status === 'published'
            || ($this->status === 'scheduled' && $this->publish_at && $this->publish_at->isPast()));
    }

    public function publicUrl(): string
    {
        return url('/pages/'.$this->slug);
    }
}

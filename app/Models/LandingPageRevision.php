<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['landing_page_id', 'label', 'content', 'settings', 'user_id'];

    protected function casts(): array
    {
        return ['content' => 'array', 'settings' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

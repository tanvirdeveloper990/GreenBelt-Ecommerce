<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageComponent extends Model
{
    protected $fillable = ['name', 'content', 'created_by'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }
}

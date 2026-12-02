<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingBundle extends Model
{
    protected $fillable = ['name', 'description', 'product_ids', 'discount_type', 'discount_value', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['product_ids' => 'array', 'discount_value' => 'decimal:2', 'status' => 'boolean'];
    }
}

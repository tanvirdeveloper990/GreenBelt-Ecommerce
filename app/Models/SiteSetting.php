<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public static function vendorManagementEnabled(): bool
    {
        return (bool) (static::current()['vendor_management_enabled'] ?? false);
    }

    public static function current(): array
    {
        return static::find(1)?->data ?? [];
    }
}

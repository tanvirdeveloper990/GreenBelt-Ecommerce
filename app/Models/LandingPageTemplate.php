<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPageTemplate extends Model
{
    public const CATEGORIES = [
        'furniture' => 'Furniture', 'electronics' => 'Electronics', 'fashion' => 'Fashion & Clothing',
        'beauty' => 'Beauty & Cosmetics', 'watches' => 'Watches & Accessories', 'shoes' => 'Shoes & Footwear',
        'food' => 'Grocery & Food', 'baby' => 'Baby Products', 'appliances' => 'Home Appliances', 'jewelry' => 'Jewelry',
        'sports' => 'Sports & Fitness', 'bags' => 'Bags & Backpacks', 'sales' => 'Special Offers & Campaign',
        'product' => 'Product Landing Page', 'digital' => 'Digital Products', 'seasonal' => 'Seasonal Campaign', 'lead' => 'Lead Generation',
        'skincare' => 'Skincare', 'makeup' => 'Makeup', 'haircare' => 'Haircare', 'bath-and-body' => 'Bath & Body',
        'fragrance' => 'Fragrance', 'nail-care' => 'Nail Care', 'beauty-tools' => 'Beauty Tools', 'sun-care' => 'Sun Care',
        'saved' => 'My Templates', 'section' => 'Sections',
    ];

    protected $fillable = ['name', 'kind', 'category', 'description', 'thumbnail', 'content', 'settings', 'is_system', 'system_key', 'created_by'];

    protected function casts(): array
    {
        return ['content' => 'array', 'settings' => 'array', 'is_system' => 'boolean'];
    }
}

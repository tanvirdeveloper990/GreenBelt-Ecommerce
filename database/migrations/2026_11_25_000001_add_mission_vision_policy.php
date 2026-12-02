<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('policies')->insertOrIgnore([
            'slug' => 'mission-vision',
            'title' => 'Mission & Vision',
            'content' => '<h2>Our Mission</h2><p>Offer practical, thoughtfully designed leather goods for everyday life.</p><h2>Our Vision</h2><p>Become a trusted destination for anyone looking for leather bags, wallets and handbags they can carry with confidence.</p>',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('policies')->where('slug', 'mission-vision')->delete();
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mission_vision_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description');
            $table->string('image', 2048);
            $table->timestamps();
        });

        $policy = DB::table('policies')->where('slug', 'mission-vision')->first();
        if (! $policy || ! trim($policy->content ?? '')) {
            return;
        }

        $parts = preg_split('/<h2\\b[^>]*>(.*?)<\\/h2>/is', $policy->content, -1, PREG_SPLIT_DELIM_CAPTURE);
        $title = $policy->title;
        $images = ['espresso-top-handle.webp', 'cognac-bifold-wallet.webp'];
        $index = 0;
        foreach ($parts as $position => $part) {
            if ($position % 2 === 1) {
                $title = html_entity_decode(strip_tags($part), ENT_QUOTES, 'UTF-8');
            } elseif (trim(strip_tags($part)) !== '') {
                DB::table('mission_vision_blocks')->insert([
                    'title' => mb_substr(trim($title) ?: $policy->title, 0, 150),
                    'description' => $part,
                    'image' => '/assets/chowdhury-leather/'.$images[$index++ % count($images)],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_vision_blocks');
    }
};

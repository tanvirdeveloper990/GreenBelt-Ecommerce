<?php

use App\Support\ProductSlug;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('slug', ProductSlug::MAX_LENGTH)->nullable()->unique();
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 320)->nullable();
        });

        DB::table('products')->whereNull('slug')->select('id', 'name')->chunkById(200, function ($products) {
            foreach ($products as $product) {
                DB::table('products')->where('id', $product->id)->update([
                    'slug' => ProductSlug::unique($product->name),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'meta_title', 'meta_description']);
        });
    }
};

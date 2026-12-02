<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('description', 1000)->nullable();
            $table->json('product_ids');
            $table->string('discount_type', 10)->default('percent');
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->boolean('status')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('bundle_discount', 12, 2)->default(0)->after('discount_amount');
            $table->foreignId('bundle_id')->nullable()->after('bundle_discount')->constrained('landing_bundles')->nullOnDelete();
        });

        Schema::table('landing_pages', function (Blueprint $table) {
            $table->string('page_type', 16)->default('single')->after('product_id');
            $table->json('product_ids')->nullable()->after('page_type');
            $table->string('generation_key', 64)->nullable()->unique()->after('version');
        });
    }

    public function down(): void
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            $table->dropUnique(['generation_key']);
            $table->dropColumn(['page_type', 'product_ids', 'generation_key']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('bundle_id');
            $table->dropColumn('bundle_discount');
        });
        Schema::dropIfExists('landing_bundles');
    }
};

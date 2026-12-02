<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 160)->unique();
            $table->string('status', 16)->default('draft')->index();
            $table->timestamp('publish_at')->nullable()->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('password')->nullable();
            $table->longText('draft_content')->nullable();
            $table->longText('published_content')->nullable();
            $table->json('settings')->nullable();
            $table->json('published_settings')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('landing_page_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')->constrained()->cascadeOnDelete();
            $table->string('label', 60);
            $table->longText('content');
            $table->json('settings')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('landing_page_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->string('kind', 12)->default('page')->index();
            $table->string('category', 60)->index();
            $table->string('description', 500)->nullable();
            $table->string('thumbnail', 2048)->nullable();
            $table->longText('content');
            $table->json('settings')->nullable();
            $table->boolean('is_system')->default(false)->index();
            $table->string('system_key', 80)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('landing_page_components', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->longText('content');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('landing_builder_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('landing_page_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('landing_page_id')->nullable()->constrained()->nullOnDelete();
            $table->string('form_type', 24)->index();
            $table->string('name', 160)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('message')->nullable();
            $table->json('data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('landing_page_id')->nullable()->after('source')->constrained()->nullOnDelete();
        });

        foreach ([
            'landing_pages.manage' => 'Create, design and publish landing pages',
            'landing_pages.scripts' => 'Add custom JavaScript and tracking scripts to landing pages',
        ] as $name => $description) {
            DB::table('permissions')->insertOrIgnore(['name' => $name, 'description' => $description, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('landing_page_id');
        });
        Schema::dropIfExists('landing_page_submissions');
        Schema::dropIfExists('landing_builder_settings');
        Schema::dropIfExists('landing_page_components');
        Schema::dropIfExists('landing_page_templates');
        Schema::dropIfExists('landing_page_revisions');
        Schema::dropIfExists('landing_pages');
        DB::table('permissions')->whereIn('name', ['landing_pages.manage', 'landing_pages.scripts'])->delete();
    }
};

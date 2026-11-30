<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('role')->default('customer')->index();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->string('seed_variety')->nullable();
            $table->unsignedInteger('seed_quantity')->nullable();
            $table->string('sku')->nullable()->unique();
            $table->string('growing_season')->nullable();
            $table->text('germination_info')->nullable();
            $table->text('sowing_instructions')->nullable();
            $table->text('cultivation_details')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_seasonal')->default(false);
        });
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('weight')->nullable();
            $table->unsignedInteger('seed_quantity')->nullable();
            $table->unsignedBigInteger('price_minor')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamps();
        });
        Schema::create('inventories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variant_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
        });
        Schema::create('product_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });
        Schema::create('product_attributes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('value');
            $table->unique(['product_id', 'name']);
            $table->timestamps();
        });
        foreach (['blog_categories', 'blog_tags'] as $name) {
            Schema::create($name, function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->timestamps();
            });
        }
        Schema::table('posts', function (Blueprint $table): void {
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('featured_image')->nullable();
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();
        });
        Schema::create('post_tag', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blog_tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['post_id', 'blog_tag_id']);
        });
        Schema::create('homepage_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->text('subtitle')->nullable();
            $table->string('image')->nullable();
            $table->string('link_url')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        Schema::create('business_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });
        Schema::create('contact_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->text('message');
            $table->string('status')->default('new')->index();
            $table->timestamps();
        });
        Schema::create('newsletter_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->timestamp('subscribed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['newsletter_subscriptions', 'contact_submissions', 'business_settings', 'homepage_banners', 'post_tag'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('author_id');
            $table->dropConstrainedForeignId('blog_category_id');
            $table->dropColumn(['featured_image', 'seo_title', 'seo_description']);
        });
        foreach (['blog_tags', 'blog_categories', 'product_attributes', 'product_images', 'inventories', 'product_variants'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['sku']);
            $table->dropColumn(['seed_variety', 'seed_quantity', 'sku', 'growing_season', 'germination_info', 'sowing_instructions', 'cultivation_details', 'is_featured', 'is_seasonal']);
        });
        Schema::dropIfExists('users');
    }
};

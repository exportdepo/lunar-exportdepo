<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $collectionTable = config('lunar.database.table_prefix', 'lunar_').'collections';
        $productTable = config('lunar.database.table_prefix', 'lunar_').'products';

        Schema::create('storefront_section_items', function (Blueprint $table) use ($collectionTable, $productTable) {
            $table->id();
            $table->foreignId('storefront_section_id')
                ->constrained('storefront_sections')
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained($productTable)
                ->nullOnDelete();
            $table->foreignId('collection_id')
                ->nullable()
                ->constrained($collectionTable)
                ->nullOnDelete();
            $table->string('label_tr', 120)->nullable();
            $table->string('label_en', 120)->nullable();
            $table->string('subtitle_tr', 255)->nullable();
            $table->string('subtitle_en', 255)->nullable();
            $table->string('badge_tr', 60)->nullable();
            $table->string('badge_en', 60)->nullable();
            $table->string('cta_label_tr', 60)->nullable();
            $table->string('cta_label_en', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['storefront_section_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_section_items');
    }
};

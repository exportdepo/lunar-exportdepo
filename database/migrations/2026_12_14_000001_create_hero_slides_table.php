<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $productTable = config('lunar.database.table_prefix', 'lunar_').'products';

        Schema::create('hero_slides', function (Blueprint $table) use ($productTable) {
            $table->id();
            $table->foreignId('product_id')
                ->nullable()
                ->constrained($productTable)
                ->nullOnDelete();
            $table->string('badge_tr', 60)->nullable();
            $table->string('badge_en', 60)->nullable();
            $table->string('title_tr', 160)->nullable();
            $table->string('title_en', 160)->nullable();
            $table->text('subtitle_tr')->nullable();
            $table->text('subtitle_en')->nullable();
            $table->string('cta_label_tr', 60)->nullable();
            $table->string('cta_label_en', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->string('image_path', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $collectionTable = config('lunar.database.table_prefix', 'lunar_').'collections';

        Schema::create('storefront_sections', function (Blueprint $table) use ($collectionTable) {
            $table->id();
            $table->foreignId('collection_id')
                ->nullable()
                ->constrained($collectionTable)
                ->cascadeOnDelete();
            $table->string('type', 40)->index();
            $table->string('title_tr', 160)->nullable();
            $table->string('title_en', 160)->nullable();
            $table->string('subtitle_tr', 255)->nullable();
            $table->string('subtitle_en', 255)->nullable();
            $table->string('cta_label_tr', 60)->nullable();
            $table->string('cta_label_en', 60)->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->json('config')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['collection_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_sections');
    }
};

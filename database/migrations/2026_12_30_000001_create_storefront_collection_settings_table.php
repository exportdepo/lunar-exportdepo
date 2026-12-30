<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $collectionTable = config('lunar.database.table_prefix', 'lunar_').'collections';

        Schema::create('storefront_collection_settings', function (Blueprint $table) use ($collectionTable) {
            $table->id();
            $table->foreignId('collection_id')
                ->unique()
                ->constrained($collectionTable)
                ->cascadeOnDelete();
            $table->string('display_mode', 20)->default('plp')->index();
            $table->boolean('show_quick_filters')->default(true);
            $table->json('filterable_attribute_ids')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('storefront_collection_settings');
    }
};

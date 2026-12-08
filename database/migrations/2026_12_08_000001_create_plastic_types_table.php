<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plastic_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->unsignedTinyInteger('resin_number')->unique();
            $table->string('full_name');
            $table->string('recyclability_tier', 20);
            $table->string('recyclability_label', 100);
            $table->text('description');
            $table->json('common_items_json');
            $table->text('safety_note');
            $table->json('disposal_guide_json');
            $table->boolean('is_recyclable')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plastic_types');
    }
};

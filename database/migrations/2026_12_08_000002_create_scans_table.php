<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('plastic_type_id')->nullable()->constrained('plastic_types')->nullOnDelete();
            $table->string('image_path');
            $table->float('confidence')->default(0);
            $table->json('bbox_json')->nullable();
            $table->string('status', 20)->default('detected');
            $table->timestamps();

            $table->index(['user_id', 'created_at'], 'idx_scans_user_created_at');
            $table->index(['user_id', 'plastic_type_id', 'created_at'], 'idx_scans_user_plastic_created_at');
            $table->index(['user_id', 'status'], 'idx_scans_user_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scans');
    }
};

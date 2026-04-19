<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classified_ads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price')->nullable()->comment('Price in Rials');
            $table->string('price_type', 20)->default('fixed')->comment('fixed, negotiable');
            $table->string('location')->nullable();
            $table->string('city', 60)->nullable();
            $table->string('district', 60)->nullable();
            $table->string('area', 120)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('expired')->default(false);
            $table->boolean('featured')->default(false);
            $table->string('badge', 20)->nullable()->comment('vip, urgent, featured, top, highlighted');
            $table->string('ad_type', 40)->comment('equipment_rental, location_listing, collaboration, job_listing, other');
            $table->string('equipment_type', 60)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->boolean('chat_option')->default(true);
            $table->unsignedSmallInteger('listing_duration_days')->default(30);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->decimal('ctr', 8, 2)->nullable();
            // Collaboration-specific
            $table->string('project_type', 30)->nullable()->comment('film, series, theater, commercial');
            $table->string('genre', 80)->nullable();
            $table->text('story_summary')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['ad_type', 'is_active', 'expired']);
            $table->index(['city', 'is_active']);
            $table->index(['featured', 'is_active']);
            $table->index(['user_id']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classified_ads');
    }
};

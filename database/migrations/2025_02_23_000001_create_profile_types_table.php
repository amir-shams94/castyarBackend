<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 80)->unique();
            $table->string('description', 500)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('profile_type_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_type_id')->constrained()->cascadeOnDelete();
            $table->string('key', 80); // e.g. first_name, bio, gallery
            $table->string('label', 120);
            $table->string('type', 50); // text, textarea, rich_text, number, select, json, file, gallery, video_gallery, repeater
            $table->json('options')->nullable(); // for select: [{value, label}], for file: max_count, accepted
            $table->json('validation')->nullable(); // max, min, required
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_required')->default(false);
            $table->timestamps();
            $table->unique(['profile_type_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_type_fields');
        Schema::dropIfExists('profile_types');
    }
};

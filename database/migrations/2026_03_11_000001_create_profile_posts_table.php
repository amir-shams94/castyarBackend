<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('post'); // post | story
            $table->string('title', 255)->nullable();
            $table->text('caption')->nullable();
            $table->string('image_path', 500)->nullable();
            $table->string('image_disk', 50)->nullable()->default('public');
            $table->timestamp('expires_at')->nullable(); // for story (e.g. 24h)
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_posts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screenplays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug', 120)->unique();
            $table->text('summary')->nullable();
            $table->text('excerpt_public')->nullable()->comment('First 10 pages for public');
            $table->text('excerpt_vip')->nullable()->comment('First 30 pages for VIP members');
            $table->longText('body')->nullable()->comment('Full text for buyers');
            $table->foreignId('screenplay_genre_id')->nullable()->constrained('screenplay_genres')->nullOnDelete();
            $table->foreignId('screenplay_type_id')->nullable()->constrained('screenplay_types')->nullOnDelete();
            $table->foreignId('screenplay_status_id')->nullable()->constrained('screenplay_statuses')->nullOnDelete();
            $table->foreignId('screenplay_price_type_id')->nullable()->constrained('screenplay_price_types')->nullOnDelete();
            $table->unsignedBigInteger('price_amount')->nullable()->comment('Price in Rials when price_type is paid');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'profile_id']);
            $table->index(['screenplay_genre_id', 'is_active']);
            $table->index(['screenplay_type_id', 'is_active']);
            $table->index(['screenplay_status_id', 'is_active']);
            $table->index(['screenplay_price_type_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screenplays');
    }
};

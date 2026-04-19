<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classified_collaboration_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classified_ad_id')->constrained('classified_ads')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('age_range', 40)->nullable();
            $table->string('gender', 40)->nullable();
            $table->json('skills')->nullable();
            $table->string('proposed_salary', 120)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['classified_ad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classified_collaboration_roles');
    }
};

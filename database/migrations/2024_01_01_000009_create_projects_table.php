<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 50)->nullable(); // film, theater, series, commercial
            $table->string('genre', 100)->nullable();
            $table->text('story_summary')->nullable();
            $table->date('start_date')->nullable();
            $table->decimal('budget', 15, 0)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('poster_image', 500)->nullable();
            $table->string('status', 20)->default('open'); // open, closed
            $table->date('deadline')->nullable();
            $table->timestamps();
        });

        Schema::create('project_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crew_role_id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->string('age_range', 50)->nullable();
            $table->string('gender', 20)->nullable();
            $table->json('skills')->nullable();
            $table->decimal('suggested_salary', 12, 0)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_roles');
        Schema::dropIfExists('projects');
    }
};

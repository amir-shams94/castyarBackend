<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->string('level')->nullable(); // مقدماتی، پیشرفته، ...
            $table->unsignedInteger('price')->default(0);
            $table->unsignedSmallInteger('sessions')->default(0);
            $table->string('duration')->nullable(); // 08:30:00
            $table->string('duration_label')->nullable(); // ۵ جلسه
            $table->string('thumbnail')->nullable();
            $table->string('image')->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->boolean('is_popular')->default(false);
            $table->boolean('is_free')->default(true);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};

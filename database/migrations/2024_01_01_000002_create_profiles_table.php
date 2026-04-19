<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('city', 100)->nullable();
            $table->json('cities_of_activity')->nullable();
            $table->text('bio')->nullable();
            $table->string('alias', 100)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->string('domain', 50)->nullable(); // cinema, theater, tv, digital
            $table->json('skills')->nullable();
            $table->string('height', 20)->nullable();
            $table->string('age', 20)->nullable();
            $table->string('eye_color', 50)->nullable();
            $table->json('resume')->nullable(); // [{ title, role, year }]
            $table->timestamps();
        });

        Schema::create('crew_role_profile', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crew_role_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['profile_id', 'crew_role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_role_profile');
        Schema::dropIfExists('profiles');
    }
};

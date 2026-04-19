<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screenplay_adaptation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screenplay_id')->constrained('screenplays')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending'); // pending, accepted, rejected
            $table->timestamps();
            $table->unique(['screenplay_id', 'user_id']);
        });

        Schema::create('screenplay_price_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screenplay_id')->constrained('screenplays')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount')->comment('Offer amount in Rials');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending'); // pending, accepted, rejected
            $table->timestamps();
        });

        Schema::create('screenplay_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screenplay_id')->constrained('screenplays')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->timestamp('purchased_at')->useCurrent();
            $table->timestamps();
            $table->unique(['screenplay_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screenplay_purchases');
        Schema::dropIfExists('screenplay_price_offers');
        Schema::dropIfExists('screenplay_adaptation_requests');
    }
};

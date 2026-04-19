<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classified_banner_ads', function (Blueprint $table) {
            $table->id();
            $table->string('size', 20)->comment('header, sidebar, footer, popup');
            $table->string('image_path')->nullable();
            $table->string('href')->nullable();
            $table->string('alt', 255)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('pricing_model', 10)->comment('cpc, cpm, fixed');
            $table->boolean('placement_auction')->default(false);
            $table->unsignedInteger('impressions')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->decimal('ctr', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['size', 'is_active']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classified_banner_ads');
    }
};

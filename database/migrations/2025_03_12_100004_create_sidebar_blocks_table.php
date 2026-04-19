<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sidebar_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('type', 50)->comment('articles, news, links, banner, custom');
            $table->string('context', 50)->default('crew_profile')->comment('crew_profile, default, ...');
            $table->json('config')->nullable()->comment('تنظیمات مثل limit، لینک‌ها، تصویر بنر');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sidebar_blocks');
    }
};

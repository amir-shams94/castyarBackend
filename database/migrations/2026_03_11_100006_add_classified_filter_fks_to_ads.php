<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classified_ads', function (Blueprint $table) {
            $table->foreignId('classified_category_id')->nullable()->after('user_id')->constrained('classified_categories')->nullOnDelete();
            $table->foreignId('classified_city_id')->nullable()->after('classified_category_id')->constrained('classified_cities')->nullOnDelete();
            $table->foreignId('classified_district_id')->nullable()->after('classified_city_id')->constrained('classified_districts')->nullOnDelete();
            $table->foreignId('classified_equipment_type_id')->nullable()->after('ad_type')->constrained('classified_equipment_types')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('classified_ads', function (Blueprint $table) {
            $table->dropForeign(['classified_category_id']);
            $table->dropForeign(['classified_city_id']);
            $table->dropForeign(['classified_district_id']);
            $table->dropForeign(['classified_equipment_type_id']);
        });
    }
};

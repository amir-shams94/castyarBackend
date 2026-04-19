<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_types', function (Blueprint $table) {
            $table->boolean('can_use_screenplay')->default(false)->after('can_use_education');
        });
    }

    public function down(): void
    {
        Schema::table('profile_types', function (Blueprint $table) {
            $table->dropColumn('can_use_screenplay');
        });
    }
};

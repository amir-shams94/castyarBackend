<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->foreignId('profile_type_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->json('data')->nullable()->after('resume'); // dynamic field values by key
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropForeign(['profile_type_id']);
            $table->dropColumn('data');
        });
    }
};

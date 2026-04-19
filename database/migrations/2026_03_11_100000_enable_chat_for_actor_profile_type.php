<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('profile_types')
            ->where('slug', 'actor')
            ->update(['can_use_chat' => true]);
    }

    public function down(): void
    {
        DB::table('profile_types')
            ->where('slug', 'actor')
            ->update(['can_use_chat' => false]);
    }
};

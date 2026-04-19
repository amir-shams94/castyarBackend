<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('users')->select('id', 'profile_type')->get();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_type');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('profile_type')->nullable()->after('password');
        });

        foreach ($rows as $row) {
            if ($row->profile_type !== null && $row->profile_type !== '') {
                DB::table('users')->where('id', $row->id)->update([
                    'profile_type' => json_encode([$row->profile_type]),
                ]);
            }
        }
    }

    public function down(): void
    {
        $rows = DB::table('users')->select('id', 'profile_type')->get();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_type');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('profile_type', 50)->nullable()->after('password');
        });

        foreach ($rows as $row) {
            if ($row->profile_type !== null) {
                $arr = json_decode($row->profile_type, true);
                $first = is_array($arr) && count($arr) > 0 ? $arr[0] : null;
                if ($first !== null) {
                    DB::table('users')->where('id', $row->id)->update(['profile_type' => $first]);
                }
            }
        }
    }
};

<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $userRole = Role::where('slug', 'user')->first();
        $actorRole = Role::where('slug', 'actor')->first();
        $producerRole = Role::where('slug', 'producer')->first();

        $testUser = User::updateOrCreate(
            ['phone' => '09124788082'],
            [
                'name' => 'کاربر تست',
                'email' => '09124788082@phone.castyar.local',
                'password' => Hash::make('123456'),
                'profile_type' => 'actor',
                'is_admin' => false,
            ]
        );
        if (! $testUser->profile) {
            Profile::create(['user_id' => $testUser->id]);
        }
        if ($userRole && ! $testUser->roles()->where('slug', 'user')->exists()) {
            $testUser->roles()->attach($userRole->id);
        }
        if ($actorRole && ! $testUser->roles()->where('slug', 'actor')->exists()) {
            $testUser->roles()->attach($actorRole->id);
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@castyar.local'],
            [
                'name' => 'ادمین',
                'phone' => '09120000000',
                'password' => Hash::make('123456'),
                'profile_type' => null,
                'is_admin' => true,
            ]
        );
        if ($adminRole && ! $admin->roles()->where('slug', 'admin')->exists()) {
            $admin->roles()->attach($adminRole->id);
        }

        $producer = User::updateOrCreate(
            ['phone' => '09121111111'],
            [
                'name' => 'تهیه‌کننده تست',
                'email' => 'producer@castyar.local',
                'password' => Hash::make('123456'),
                'profile_type' => 'producer',
                'is_admin' => false,
            ]
        );
        if (! $producer->profile) {
            Profile::create(['user_id' => $producer->id, 'city' => 'تهران']);
        }
        if ($userRole && ! $producer->roles()->where('slug', 'user')->exists()) {
            $producer->roles()->attach($userRole->id);
        }
        if ($producerRole && ! $producer->roles()->where('slug', 'producer')->exists()) {
            $producer->roles()->attach($producerRole->id);
        }
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalUsers = User::query()->count();
        $todayUsers = User::query()->whereDate('created_at', today())->count();
        $admins = User::query()->where('is_admin', true)->count();

        return [
            Stat::make('کل کاربران', $totalUsers)
                ->description('ثبت‌نام‌شده در پلتفرم')
                ->icon('heroicon-o-users')
                ->color('primary'),
            Stat::make('ثبت‌نام امروز', $todayUsers)
                ->description('کاربر جدید امروز')
                ->icon('heroicon-o-user-plus')
                ->color('success'),
            Stat::make('ادمین‌ها', $admins)
                ->description('دسترسی به پنل')
                ->icon('heroicon-o-shield-check')
                ->color('warning'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Filament\Resources\ProfileResource;
use App\Models\Profile;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProfiles extends ListRecords
{
    protected static string $resource = ProfileResource::class;

    protected function getHeaderActions(): array
    {
        $pendingCount = Profile::pending()->count();

        return [
            Action::make('pending')
                ->label($pendingCount > 0 ? 'پروفایل‌های در انتظار تایید (' . $pendingCount . ')' : 'در انتظار تایید')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->url(ProfileResource::getUrl('index', ['tableFilters' => ['status' => ['value' => Profile::STATUS_PENDING]]]))
                ->visible($pendingCount > 0),
            CreateAction::make()->label('افزودن پروفایل'),
        ];
    }
}

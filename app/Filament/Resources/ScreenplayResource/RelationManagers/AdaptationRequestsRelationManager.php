<?php

namespace App\Filament\Resources\ScreenplayResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class AdaptationRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'adaptationRequests';

    protected static ?string $title = 'درخواست‌های خرید حق اقتباس';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه'),
                TextColumn::make('user.name')->label('کاربر'),
                TextColumn::make('message')->label('پیام')->limit(50),
                TextColumn::make('status')->label('وضعیت'),
                TextColumn::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i'),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

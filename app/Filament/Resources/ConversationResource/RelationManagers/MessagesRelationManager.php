<?php

namespace App\Filament\Resources\ConversationResource\RelationManagers;

use App\Models\ChatMessage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'پیام‌ها';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه'),
                TextColumn::make('sender.name')->label('فرستنده'),
                TextColumn::make('type')->label('نوع')->formatStateUsing(fn ($state) => match ($state) {
                    'text' => 'متن',
                    'image' => 'تصویر',
                    'video' => 'ویدئو',
                    'file' => 'فایل',
                    'voice' => 'صوتی',
                    default => $state,
                }),
                TextColumn::make('body')->label('متن')->limit(50),
                TextColumn::make('file_name')->label('فایل'),
                TextColumn::make('created_at')->label('زمان')->dateTime('Y/m/d H:i'),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}

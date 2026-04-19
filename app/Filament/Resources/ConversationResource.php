<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ConversationResource\Pages;
use App\Models\Conversation;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class ConversationResource extends Resource
{
    protected static ?string $model = Conversation::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'مکالمات';

    protected static ?string $modelLabel = 'مکالمه';

    protected static ?string $pluralModelLabel = 'مکالمات';

    protected static ?string $navigationGroup = 'سیستم چت داخلی';

    protected static ?int $navigationSort = 2;

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('مکالمه')->schema([
                    TextEntry::make('participant1.name')->label('کاربر ۱'),
                    TextEntry::make('participant2.name')->label('کاربر ۲'),
                    TextEntry::make('created_at')->label('شروع')->dateTime('Y/m/d H:i'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('participant1.name')->label('کاربر ۱')->searchable()->sortable(),
                TextColumn::make('participant2.name')->label('کاربر ۲')->searchable()->sortable(),
                TextColumn::make('messages_count')->label('تعداد پیام')->counts('messages')->sortable(),
                TextColumn::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                \Filament\Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\ConversationResource\RelationManagers\MessagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListConversations::route('/'),
            'view' => Pages\ViewConversation::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScreenplayStatusResource\Pages;
use App\Models\ScreenplayStatus;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class ScreenplayStatusResource extends Resource
{
    protected static ?string $model = ScreenplayStatus::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'وضعیت‌های فیلمنامه';
    protected static ?string $modelLabel = 'وضعیت';
    protected static ?string $pluralModelLabel = 'وضعیت‌های فیلمنامه';
    protected static ?string $navigationGroup = 'فیلمنامه';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->label('نام')->required()->maxLength(100),
                TextInput::make('slug')->label('اسلاگ')->required()->maxLength(80)->unique(ignoreRecord: true)->regex('/^[a-z0-9\-]+$/'),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                Toggle::make('is_active')->label('فعال')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('name')->label('نام')->searchable()->sortable(),
                TextColumn::make('slug')->label('اسلاگ')->searchable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScreenplayStatuses::route('/'),
            'create' => Pages\CreateScreenplayStatus::route('/create'),
            'edit' => Pages\EditScreenplayStatus::route('/{record}/edit'),
        ];
    }
}

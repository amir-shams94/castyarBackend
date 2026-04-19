<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScreenplayGenreResource\Pages;
use App\Models\ScreenplayGenre;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class ScreenplayGenreResource extends Resource
{
    protected static ?string $model = ScreenplayGenre::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'ژانرهای فیلمنامه';
    protected static ?string $modelLabel = 'ژانر';
    protected static ?string $pluralModelLabel = 'ژانرهای فیلمنامه';
    protected static ?string $navigationGroup = 'فیلمنامه';
    protected static ?int $navigationSort = 1;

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
            'index' => Pages\ListScreenplayGenres::route('/'),
            'create' => Pages\CreateScreenplayGenre::route('/create'),
            'edit' => Pages\EditScreenplayGenre::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClassifiedCityResource\Pages;
use App\Filament\Resources\ClassifiedCityResource\RelationManagers\DistrictsRelationManager;
use App\Models\ClassifiedCity;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Str;

class ClassifiedCityResource extends Resource
{
    protected static ?string $model = ClassifiedCity::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationLabel = 'شهرها';
    protected static ?string $modelLabel = 'شهر';
    protected static ?string $pluralModelLabel = 'شهرها';
    protected static ?string $navigationGroup = 'آگهی‌ها';
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->label('نام')->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug($state))),
                TextInput::make('slug')->label('اسلاگ')->required()->maxLength(80)->unique(ignoreRecord: true),
                TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->default(0),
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
                TextColumn::make('districts_count')->label('منطقه‌ها')->counts('districts'),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
            ])
            ->defaultSort('sort_order')
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [DistrictsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClassifiedCities::route('/'),
            'create' => Pages\CreateClassifiedCity::route('/create'),
            'edit' => Pages\EditClassifiedCity::route('/{record}/edit'),
        ];
    }
}

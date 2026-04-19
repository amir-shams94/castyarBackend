<?php

namespace App\Filament\Resources;

use App\Models\ClassifiedEquipmentType;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Str;

class ClassifiedEquipmentTypeResource extends Resource
{
    protected static ?string $model = ClassifiedEquipmentType::class;

    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';
    protected static ?string $navigationLabel = 'نوع تجهیزات';
    protected static ?string $modelLabel = 'نوع تجهیزات';
    protected static ?string $pluralModelLabel = 'انواع تجهیزات';
    protected static ?string $navigationGroup = 'آگهی‌ها';
    protected static ?int $navigationSort = 5;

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
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
            ])
            ->defaultSort('sort_order')
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => \App\Filament\Resources\ClassifiedEquipmentTypeResource\Pages\ListClassifiedEquipmentTypes::route('/'),
            'create' => \App\Filament\Resources\ClassifiedEquipmentTypeResource\Pages\CreateClassifiedEquipmentType::route('/create'),
            'edit' => \App\Filament\Resources\ClassifiedEquipmentTypeResource\Pages\EditClassifiedEquipmentType::route('/{record}/edit'),
        ];
    }
}

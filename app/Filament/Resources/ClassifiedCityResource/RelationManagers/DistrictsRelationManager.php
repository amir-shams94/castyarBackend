<?php

namespace App\Filament\Resources\ClassifiedCityResource\RelationManagers;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class DistrictsRelationManager extends RelationManager
{
    protected static string $relationship = 'districts';

    protected static ?string $title = 'منطقه‌ها / محله‌ها';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->label('نام')->required()->maxLength(255)->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug($state))),
                TextInput::make('slug')->label('اسلاگ')->required()->maxLength(80),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                Toggle::make('is_active')->label('فعال')->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه'),
                TextColumn::make('name')->label('نام'),
                TextColumn::make('slug')->label('اسلاگ'),
                TextColumn::make('sort_order')->label('ترتیب'),
                IconColumn::make('is_active')->label('فعال')->boolean(),
            ])
            ->headerActions([CreateAction::make()->label('افزودن منطقه')->mutateFormDataUsing(function (array $data) {
                if (empty($data['slug']) && ! empty($data['name'])) {
                    $data['slug'] = Str::slug($data['name']);
                }
                return $data;
            })])
            ->actions([EditAction::make(), DeleteAction::make()])
            ->defaultSort('sort_order');
    }
}

<?php

namespace App\Filament\Resources\ProjectResource\RelationManagers;

use App\Models\CrewRole;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TagsInput;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\DeleteAction;

class ProjectRolesRelationManager extends RelationManager
{
    protected static string $relationship = 'projectRoles';

    protected static ?string $title = 'نقش‌های مورد نیاز';

    protected static ?string $recordTitleAttribute = 'id';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('crew_role_id')
                    ->label('نقش')
                    ->options(CrewRole::orderBy('sort_order')->pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Textarea::make('description')->label('شرح نقش')->rows(2)->nullable(),
                TextInput::make('age_range')->label('محدوده سنی')->maxLength(50)->nullable(),
                Select::make('gender')
                    ->label('جنسیت')
                    ->options([
                        'male' => 'مرد',
                        'female' => 'زن',
                        'any' => 'هر دو',
                    ])
                    ->nullable(),
                TagsInput::make('skills')->label('مهارت‌های لازم')->nullable(),
                TextInput::make('suggested_salary')->label('دستمزد پیشنهادی')->numeric()->nullable(),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('crewRole.name')->label('نقش'),
                TextColumn::make('description')->label('شرح')->limit(40),
                TextColumn::make('age_range')->label('سن'),
                TextColumn::make('gender')->label('جنسیت')->formatStateUsing(fn ($state) => match ($state) {
                    'male' => 'مرد',
                    'female' => 'زن',
                    'any' => 'هر دو',
                    default => $state,
                }),
                TextColumn::make('suggested_salary')->label('دستمزد')->numeric(),
                TextColumn::make('sort_order')->label('ترتیب'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}

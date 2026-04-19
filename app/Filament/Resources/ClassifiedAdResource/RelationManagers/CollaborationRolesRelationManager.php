<?php

namespace App\Filament\Resources\ClassifiedAdResource\RelationManagers;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CollaborationRolesRelationManager extends RelationManager
{
    protected static string $relationship = 'collaborationRoles';

    protected static ?string $title = 'نقش‌های همکاری';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('title')->label('عنوان نقش')->required()->maxLength(255),
                Textarea::make('description')->label('توضیحات')->rows(3)->nullable(),
                TextInput::make('age_range')->label('بازه سنی')->maxLength(40)->nullable(),
                TextInput::make('gender')->label('جنسیت')->maxLength(40)->nullable(),
                TextInput::make('skills')
                    ->label('مهارت‌ها (با کاما جدا کنید)')
                    ->placeholder('مثال: بازیگری، بیان، بداهه')
                    ->nullable()
                    ->dehydrateUsing(fn ($state) => $state ? array_map('trim', explode(',', $state)) : null),
                TextInput::make('proposed_salary')->label('حقوق پیشنهادی')->maxLength(120)->nullable(),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه'),
                TextColumn::make('title')->label('عنوان')->limit(40),
                TextColumn::make('age_range')->label('بازه سنی')->placeholder('—'),
                TextColumn::make('gender')->label('جنسیت')->placeholder('—'),
                TextColumn::make('proposed_salary')->label('حقوق')->placeholder('—'),
                TextColumn::make('sort_order')->label('ترتیب'),
            ])
            ->headerActions([
                CreateAction::make()->label('افزودن نقش'),
            ])
            ->actions([
                EditAction::make()
                    ->mutateFormDataBeforeFill(fn (array $data) => array_merge($data, [
                        'skills' => is_array($data['skills'] ?? null) ? implode(', ', $data['skills']) : ($data['skills'] ?? ''),
                    ])),
                DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}

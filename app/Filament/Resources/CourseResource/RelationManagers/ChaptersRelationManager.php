<?php

namespace App\Filament\Resources\CourseResource\RelationManagers;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class ChaptersRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    protected static ?string $title = 'فصل‌ها و جلسات';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('title')->label('عنوان فصل')->required()->maxLength(255),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                Repeater::make('lessons')
                    ->label('جلسات این فصل')
                    ->relationship()
                    ->schema([
                        TextInput::make('title')->label('عنوان جلسه')->required()->maxLength(255),
                        TextInput::make('duration')->label('مدت (مثلاً ۳۰ دقیقه)')->maxLength(50)->nullable(),
                        TextInput::make('video_url')->label('لینک ویدیو (دوره آنلاین)')->url()->maxLength(500)->nullable(),
                        TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                    ])
                    ->defaultItems(0)
                    ->columnSpanFull()
                    ->visible(fn ($record) => $record !== null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('lessons_count')->label('تعداد جلسات')->counts('lessons')->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                \Filament\Tables\Actions\CreateAction::make()->label('فصل جدید'),
            ])
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
                \Filament\Tables\Actions\DeleteAction::make(),
            ]);
    }
}

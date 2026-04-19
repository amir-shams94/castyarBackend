<?php

namespace App\Filament\Resources\CourseResource\RelationManagers;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;

class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'allReviews';

    protected static ?string $title = 'نظرات دوره';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('user')->label('نام نمایشی کاربر')->maxLength(255)->nullable(),
                TextInput::make('score')->label('امتیاز (۱–۵)')->numeric()->minValue(1)->maxValue(5)->default(5)->required(),
                Textarea::make('text')->label('متن نظر')->rows(3)->nullable(),
                Toggle::make('is_approved')->label('تأیید شده')->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('user')->label('کاربر')->placeholder('ناشناس')->searchable(),
                TextColumn::make('score')->label('امتیاز')->sortable(),
                TextColumn::make('text')->label('متن')->limit(40)->toggleable(),
                IconColumn::make('is_approved')->label('تأیید')->boolean()->sortable(),
                TextColumn::make('created_at')->label('تاریخ')->date('Y/m/d')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->headerActions([
                \Filament\Tables\Actions\CreateAction::make()->label('نظر جدید'),
            ])
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
                \Filament\Tables\Actions\DeleteAction::make(),
            ]);
    }
}

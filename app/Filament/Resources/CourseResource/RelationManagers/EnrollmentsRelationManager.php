<?php

namespace App\Filament\Resources\CourseResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'allEnrollments';

    protected static ?string $title = 'دانشجویان';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('user.name')->label('نام')->searchable()->sortable(),
                TextColumn::make('user.phone')->label('تلفن')->searchable()->toggleable(),
                TextColumn::make('amount_paid')->label('مبلغ پرداختی (ریال)')->numeric()->sortable(),
                TextColumn::make('enrolled_at')->label('تاریخ ثبت‌نام')->dateTime('Y/m/d H:i')->sortable(),
                TextColumn::make('status')->label('وضعیت')->badge()->sortable(),
            ])
            ->defaultSort('enrolled_at', 'desc')
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}

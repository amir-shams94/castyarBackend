<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CollaborationRequestResource\Pages;
use App\Models\CollaborationRequest;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;

class CollaborationRequestResource extends Resource
{
    protected static ?string $model = CollaborationRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationLabel = 'درخواست‌های همکاری';

    protected static ?string $modelLabel = 'درخواست همکاری';

    protected static ?string $pluralModelLabel = 'درخواست‌های همکاری';

    protected static ?string $navigationGroup = 'سیستم پروژه و همکاری';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('وضعیت و یادداشت‌ها')->schema([
                    Select::make('status')
                        ->label('وضعیت')
                        ->options([
                            'pending' => 'در انتظار',
                            'accepted' => 'تایید شده',
                            'rejected' => 'رد شده',
                        ])
                        ->required(),
                    Toggle::make('shortlisted')->label('لیست کوتاه (Short List)'),
                    Textarea::make('owner_notes')->label('یادداشت‌های خصوصی صاحب پروژه')->rows(4)->nullable(),
                ]),
            ]);
    }

    public static function infolist(\Filament\Infolists\Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('درخواست')->schema([
                    TextEntry::make('project.title')->label('پروژه'),
                    TextEntry::make('applicant.name')->label('متقاضی'),
                    TextEntry::make('crewRole.name')->label('نقش درخواستی'),
                    TextEntry::make('message')->label('پیام')->columnSpanFull(),
TextEntry::make('status')->label('وضعیت')->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'در انتظار',
                        'accepted' => 'تایید شده',
                        'rejected' => 'رد شده',
                    default => $state,
                    }),
                    TextEntry::make('shortlisted')->label('لیست کوتاه')->formatStateUsing(fn ($state) => $state ? 'بله' : 'خیر'),
                    TextEntry::make('owner_notes')->label('یادداشت‌های خصوصی')->columnSpanFull(),
                    TextEntry::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('project.title')->label('پروژه')->searchable()->sortable(),
                TextColumn::make('applicant.name')->label('متقاضی')->searchable()->sortable(),
                TextColumn::make('crewRole.name')->label('نقش درخواستی')->toggleable(),
                TextColumn::make('message')->label('پیام')->limit(30)->toggleable(),
                TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => match ($state) {
                    'pending' => 'در انتظار',
                    'accepted' => 'تایید شده',
                    'rejected' => 'رد شده',
                    default => $state,
                })->sortable(),
                IconColumn::make('shortlisted')->label('لیست کوتاه')->boolean()->sortable(),
                TextColumn::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options([
                    'pending' => 'در انتظار',
                    'accepted' => 'تایید شده',
                    'rejected' => 'رد شده',
                ]),
                TernaryFilter::make('shortlisted')->label('لیست کوتاه'),
            ])
            ->actions([
                \Filament\Tables\Actions\ViewAction::make(),
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCollaborationRequests::route('/'),
            'view' => Pages\ViewCollaborationRequest::route('/{record}'),
            'edit' => Pages\EditCollaborationRequest::route('/{record}/edit'),
        ];
    }
}

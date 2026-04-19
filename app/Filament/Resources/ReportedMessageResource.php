<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReportedMessageResource\Pages;
use App\Models\ReportedMessage;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Section;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\Section as InfolistSection;

class ReportedMessageResource extends Resource
{
    protected static ?string $model = ReportedMessage::class;

    protected static ?string $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'گزارش پیام‌ها';

    protected static ?string $modelLabel = 'گزارش پیام';

    protected static ?string $pluralModelLabel = 'گزارش پیام‌ها';

    protected static ?string $navigationGroup = 'سیستم چت داخلی';

    protected static ?int $navigationSort = 3;

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                InfolistSection::make('گزارش')->schema([
                    TextEntry::make('message.id')->label('شناسه پیام'),
                    TextEntry::make('message.body')->label('متن پیام'),
                    TextEntry::make('reporter.name')->label('گزارش‌دهنده'),
                    TextEntry::make('reason')->label('دلیل'),
                    TextEntry::make('status')->label('وضعیت')->formatStateUsing(fn ($state) => match ($state) {
                        'pending' => 'در انتظار',
                        'reviewed' => 'بررسی شده',
                        'resolved' => 'حل شده',
                        default => $state,
                    }),
                    TextEntry::make('admin_notes')->label('یادداشت ادمین'),
                    TextEntry::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i'),
                ]),
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('وضعیت')->schema([
                    Select::make('status')
                        ->label('وضعیت')
                        ->options([
                            'pending' => 'در انتظار',
                            'reviewed' => 'بررسی شده',
                            'resolved' => 'حل شده',
                        ])
                        ->required(),
                    Textarea::make('admin_notes')->label('یادداشت ادمین')->rows(3)->nullable(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('message.id')->label('پیام'),
                TextColumn::make('message.body')->label('متن پیام')->limit(40),
                TextColumn::make('reporter.name')->label('گزارش‌دهنده')->searchable(),
                TextColumn::make('reason')->label('دلیل')->limit(30),
                TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => match ($state) {
                    'pending' => 'در انتظار',
                    'reviewed' => 'بررسی شده',
                    'resolved' => 'حل شده',
                    default => $state,
                })->sortable(),
                TextColumn::make('created_at')->label('تاریخ')->dateTime('Y/m/d H:i')->sortable(),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('status')->label('وضعیت')->options([
                    'pending' => 'در انتظار',
                    'reviewed' => 'بررسی شده',
                    'resolved' => 'حل شده',
                ]),
            ])
            ->actions([
                \Filament\Tables\Actions\ViewAction::make(),
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReportedMessages::route('/'),
            'view' => Pages\ViewReportedMessage::route('/{record}'),
            'edit' => Pages\EditReportedMessage::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClassifiedBannerAdResource\Pages;
use App\Models\ClassifiedBannerAd;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;

class ClassifiedBannerAdResource extends Resource
{
    protected static ?string $model = ClassifiedBannerAd::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationLabel = 'بنرهای تبلیغاتی';
    protected static ?string $modelLabel = 'بنر تبلیغاتی';
    protected static ?string $pluralModelLabel = 'بنرهای تبلیغاتی';
    protected static ?string $navigationGroup = 'آگهی‌ها';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('محل و تصویر')->schema([
                    Select::make('size')
                        ->label('سایز')
                        ->options(ClassifiedBannerAd::SIZES)
                        ->required(),
                    FileUpload::make('image_path')
                        ->label('تصویر بنر')
                        ->image()
                        ->directory('classified-banners')
                        ->nullable(),
                    TextInput::make('href')->label('لینک')->url()->maxLength(255)->nullable(),
                    TextInput::make('alt')->label('متن جایگزین')->maxLength(255)->nullable(),
                ]),
                Section::make('تاریخ و قیمت‌گذاری')->schema([
                    DatePicker::make('start_date')->label('تاریخ شروع')->nullable(),
                    DatePicker::make('end_date')->label('تاریخ پایان')->nullable(),
                    Select::make('pricing_model')
                        ->label('مدل قیمت')
                        ->options(ClassifiedBannerAd::PRICING_MODELS)
                        ->required(),
                    Toggle::make('placement_auction')->label('مزایده قرارگیری')->default(false),
                ]),
                Section::make('وضعیت')->schema([
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                ImageColumn::make('image_path')->label('تصویر')->disk('public')->circular(),
                TextColumn::make('size')->label('سایز')->formatStateUsing(fn ($state) => ClassifiedBannerAd::SIZES[$state] ?? $state),
                TextColumn::make('href')->label('لینک')->limit(30)->placeholder('—'),
                TextColumn::make('impressions')->label('بازدید')->sortable(),
                TextColumn::make('clicks')->label('کلیک')->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('start_date')->label('شروع')->date('Y/m/d')->placeholder('—'),
                TextColumn::make('end_date')->label('پایان')->date('Y/m/d')->placeholder('—'),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('size')->label('سایز')->options(ClassifiedBannerAd::SIZES),
                \Filament\Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
            ])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClassifiedBannerAds::route('/'),
            'create' => Pages\CreateClassifiedBannerAd::route('/create'),
            'edit' => Pages\EditClassifiedBannerAd::route('/{record}/edit'),
        ];
    }
}

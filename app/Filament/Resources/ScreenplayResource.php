<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ScreenplayResource\Pages;
use App\Filament\Resources\ScreenplayResource\RelationManagers\AdaptationRequestsRelationManager;
use App\Filament\Resources\ScreenplayResource\RelationManagers\PriceOffersRelationManager;
use App\Models\Screenplay;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;

class ScreenplayResource extends Resource
{
    protected static ?string $model = Screenplay::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?string $navigationLabel = 'فیلمنامه‌ها';
    protected static ?string $modelLabel = 'فیلمنامه';
    protected static ?string $pluralModelLabel = 'فیلمنامه‌ها';
    protected static ?string $navigationGroup = 'فیلمنامه';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات اصلی')->schema([
                    Select::make('profile_id')
                        ->label('پروفایل (نویسنده)')
                        ->relationship('profile', 'id', fn ($q) => $q->whereHas('profileType', fn ($q2) => $q2->where('can_use_screenplay', true)))
                        ->getOptionLabelFromRecordUsing(fn ($r) => $r->user?->name . ' (پروفایل #' . $r->id . ')')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    TextInput::make('slug')->label('اسلاگ')->required()->maxLength(120)->unique(ignoreRecord: true)->regex('/^[a-z0-9\-]+$/'),
                    Textarea::make('summary')->label('خلاصه عمومی')->rows(3)->nullable(),
                ]),
                Section::make('متن و دسترسی')->schema([
                    Textarea::make('excerpt_public')->label('۱۰ صفحه اول (عمومی)')->rows(5)->nullable()->helperText('برای نمایش به همه کاربران'),
                    Textarea::make('excerpt_vip')->label('۳۰ صفحه اول (اعضای ویژه)')->rows(8)->nullable()->helperText('برای اعضای دارای اشتراک'),
                    Textarea::make('body')->label('متن کامل')->rows(12)->nullable()->helperText('فقط برای خریداران'),
                ]),
                Section::make('دسته‌بندی و قیمت')->schema([
                    Select::make('screenplay_genre_id')->label('ژانر')->relationship('genre', 'name')->searchable()->preload()->nullable(),
                    Select::make('screenplay_type_id')->label('نوع')->relationship('type', 'name')->searchable()->preload()->nullable(),
                    Select::make('screenplay_status_id')->label('وضعیت')->relationship('status', 'name')->searchable()->preload()->nullable(),
                    Select::make('screenplay_price_type_id')->label('نوع قیمت')->relationship('priceType', 'name')->searchable()->preload()->nullable(),
                    TextInput::make('price_amount')->label('مبلغ (ریال)')->numeric()->nullable(),
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('profile.user.name')->label('نویسنده')->searchable()->sortable(),
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('slug')->label('اسلاگ')->searchable()->toggleable(),
                TextColumn::make('genre.name')->label('ژانر')->toggleable(),
                TextColumn::make('type.name')->label('نوع')->toggleable(),
                TextColumn::make('status.name')->label('وضعیت')->toggleable(),
                TextColumn::make('priceType.name')->label('قیمت')->toggleable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            AdaptationRequestsRelationManager::class,
            PriceOffersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScreenplays::route('/'),
            'create' => Pages\CreateScreenplay::route('/create'),
            'edit' => Pages\EditScreenplay::route('/{record}/edit'),
        ];
    }
}

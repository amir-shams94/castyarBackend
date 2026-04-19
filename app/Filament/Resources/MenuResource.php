<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MenuResource\Pages;
use App\Models\Menu;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $navigationIcon = 'heroicon-o-bars-3';

    protected static ?string $navigationLabel = 'منوها';

    protected static ?string $modelLabel = 'آیتم منو';

    protected static ?string $pluralModelLabel = 'منوها';

    protected static ?string $navigationGroup = 'مدیریت محتوا';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                TextInput::make('url')->label('لینک (URL)')->url()->maxLength(500)->nullable(),
                Select::make('parent_id')
                    ->label('والد')
                    ->relationship('parent', 'title', fn ($query) => $query->whereNull('parent_id'))
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('location')
                    ->label('موقعیت')
                    ->options([
                        'header' => 'هدر',
                        'footer' => 'فوتر',
                        'sidebar' => 'سایدبار',
                    ])
                    ->default('header')
                    ->required(),
                TextInput::make('icon')->label('آیکون (کلاس CSS)')->maxLength(100)->nullable(),
                TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                Toggle::make('is_active')->label('فعال')->default(true),
                Toggle::make('open_in_new_tab')->label('باز شدن در تب جدید')->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('url')->label('لینک')->limit(30)->toggleable(),
                TextColumn::make('parent.title')->label('والد')->placeholder('—')->toggleable(),
                TextColumn::make('location')->label('موقعیت')->badge()->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenus::route('/'),
            'create' => Pages\CreateMenu::route('/create'),
            'edit' => Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HomeSlideResource\Pages;
use App\Models\HomeSlide;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\FileUpload;

class HomeSlideResource extends Resource
{
    protected static ?string $model = HomeSlide::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'اسلاید صفحه اصلی';

    protected static ?string $modelLabel = 'اسلاید';

    protected static ?string $pluralModelLabel = 'اسلایدهای صفحه اصلی';

    protected static ?string $navigationGroup = 'مدیریت محتوا';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اسلاید')->schema([
                    TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    Textarea::make('description')->label('توضیح')->rows(2)->nullable(),
                    TextInput::make('category')->label('دسته/بج (مثلا سینما، تجهیزات)')->maxLength(100)->nullable(),
                    FileUpload::make('image')->label('تصویر پس‌زمینه')->image()->directory('home-slides')->nullable(),
                    TextInput::make('link')->label('لینک دکمه (مثلا /crew یا /classified)')->placeholder('/crew')->maxLength(255)->nullable(),
                    TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('category')->label('دسته')->toggleable(),
                TextColumn::make('link')->label('لینک')->placeholder('—')->toggleable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHomeSlides::route('/'),
            'create' => Pages\CreateHomeSlide::route('/create'),
            'edit' => Pages\EditHomeSlide::route('/{record}/edit'),
        ];
    }
}

<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ClassifiedAdResource\Pages;
use App\Filament\Resources\ClassifiedAdResource\RelationManagers\CollaborationRolesRelationManager;
use App\Filament\Resources\ClassifiedAdResource\RelationManagers\ImagesRelationManager;
use App\Models\ClassifiedAd;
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
use Filament\Forms\Components\DatePicker;

class ClassifiedAdResource extends Resource
{
    protected static ?string $model = ClassifiedAd::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?string $navigationLabel = 'آگهی‌ها';
    protected static ?string $modelLabel = 'آگهی';
    protected static ?string $pluralModelLabel = 'آگهی‌ها';
    protected static ?string $navigationGroup = 'آگهی‌ها';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات اصلی')->schema([
                    Select::make('user_id')
                        ->label('کاربر')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    Select::make('classified_category_id')
                        ->label('دسته‌بندی')
                        ->relationship('category', 'name', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('از بخش «دسته‌بندی آگهی» در منو می‌توانید دسته‌های جدید اضافه کنید.'),
                    Textarea::make('description')->label('توضیحات')->rows(4)->nullable(),
                    Select::make('classified_equipment_type_id')
                        ->label('نوع تجهیزات')
                        ->relationship('equipmentTypeRelation', 'name', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->visible(fn ($get) => $get('classified_category_id') && \App\Models\ClassifiedCategory::find($get('classified_category_id'))?->slug === 'equipment_rental'),
                ]),
                Section::make('مکان و قیمت')->schema([
                    TextInput::make('location')->label('آدرس/موقعیت')->maxLength(255)->nullable(),
                    Select::make('classified_city_id')
                        ->label('شهر')
                        ->relationship('cityRelation', 'name', fn ($query) => $query->where('is_active', true)->orderBy('sort_order'))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->nullable(),
                    Select::make('classified_district_id')
                        ->label('منطقه / محله')
                        ->options(function ($get) {
                            $cityId = $get('classified_city_id');
                            if (! $cityId) return [];
                            return \App\Models\ClassifiedDistrict::where('classified_city_id', $cityId)->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id');
                        })
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->disabled(fn ($get) => ! $get('classified_city_id')),
                    TextInput::make('area')->label('محله/ناحیه (متن آزاد)')->maxLength(120)->nullable(),
                    TextInput::make('price')->label('قیمت (ریال)')->numeric()->nullable(),
                    Select::make('price_type')
                        ->label('نوع قیمت')
                        ->options(ClassifiedAd::PRICE_TYPES)
                        ->default('fixed'),
                    DatePicker::make('start_date')->label('تاریخ شروع')->nullable(),
                    DatePicker::make('end_date')->label('تاریخ پایان')->nullable(),
                ]),
                Section::make('تماس و مدت')->schema([
                    TextInput::make('contact_phone')->label('شماره تماس')->tel()->maxLength(20)->nullable(),
                    Toggle::make('chat_option')->label('امکان چت')->default(true),
                    TextInput::make('listing_duration_days')->label('مدت نمایش (روز)')->numeric()->default(30),
                ]),
                Section::make('وضعیت و نمایش')->schema([
                    Toggle::make('expired')->label('منقضی شده')->default(false),
                    Toggle::make('featured')->label('ویژه')->default(false),
                    Select::make('badge')
                        ->label('نشان')
                        ->options(ClassifiedAd::BADGES)
                        ->nullable(),
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
                Section::make('همکاری (اختیاری)')->schema([
                    Select::make('project_type')
                        ->label('نوع پروژه')
                        ->options([
                            'film' => 'فیلم',
                            'series' => 'سریال',
                            'theater' => 'تئاتر',
                            'commercial' => 'تبلیغاتی',
                        ])
                        ->nullable()
                        ->visible(fn ($get) => $get('classified_category_id') && \App\Models\ClassifiedCategory::find($get('classified_category_id'))?->slug === 'collaboration'),
                    TextInput::make('genre')->label('ژانر')->maxLength(80)->nullable()->visible(fn ($get) => $get('classified_category_id') && \App\Models\ClassifiedCategory::find($get('classified_category_id'))?->slug === 'collaboration'),
                    Textarea::make('story_summary')->label('خلاصه داستان')->rows(3)->nullable()->visible(fn ($get) => $get('classified_category_id') && \App\Models\ClassifiedCategory::find($get('classified_category_id'))?->slug === 'collaboration'),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('title')->label('عنوان')->searchable()->sortable()->limit(40),
                TextColumn::make('category.name')->label('دسته‌بندی')->sortable(['classified_category_id']),
                TextColumn::make('cityRelation.name')->label('شهر')->searchable()->toggleable(),
                TextColumn::make('districtRelation.name')->label('منطقه')->toggleable(),
                TextColumn::make('price')->label('قیمت')->numeric()->toggleable(),
                IconColumn::make('featured')->label('ویژه')->boolean()->sortable(),
                IconColumn::make('expired')->label('منقضی')->boolean()->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('views')->label('بازدید')->sortable()->toggleable(),
                TextColumn::make('user.name')->label('کاربر')->toggleable(),
                TextColumn::make('created_at')->label('تاریخ')->dateTime('Y/m/d')->sortable(),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('classified_category_id')->label('دسته‌بندی')->relationship('category', 'name'),
                \Filament\Tables\Filters\SelectFilter::make('classified_city_id')->label('شهر')->relationship('cityRelation', 'name'),
                \Filament\Tables\Filters\TernaryFilter::make('featured')->label('ویژه'),
                \Filament\Tables\Filters\TernaryFilter::make('expired')->label('منقضی شده'),
                \Filament\Tables\Filters\TernaryFilter::make('is_active')->label('فعال'),
            ])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            ImagesRelationManager::class,
            CollaborationRolesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListClassifiedAds::route('/'),
            'create' => Pages\CreateClassifiedAd::route('/create'),
            'edit' => Pages\EditClassifiedAd::route('/{record}/edit'),
        ];
    }
}

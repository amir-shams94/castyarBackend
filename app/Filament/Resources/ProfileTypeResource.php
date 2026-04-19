<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProfileTypeResource\Pages;
use App\Filament\Resources\ProfileTypeResource\RelationManagers\FieldsRelationManager;
use App\Models\ProfileType;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;

class ProfileTypeResource extends Resource
{
    protected static ?string $model = ProfileType::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationLabel = 'انواع پروفایل';

    protected static ?string $modelLabel = 'نوع پروفایل';

    protected static ?string $pluralModelLabel = 'انواع پروفایل';

    protected static ?string $navigationGroup = 'کاربران و پروفایل';

    protected static ?int $navigationSort = 0;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات نوع پروفایل')->schema([
                    TextInput::make('name')->label('نام')->required()->maxLength(100),
                    TextInput::make('slug')->label('اسلاگ (انگلیسی، یکتا)')->required()->maxLength(80)->unique(ignoreRecord: true)->regex('/^[a-z0-9_]+$/'),
                    Textarea::make('description')->label('توضیح')->rows(2)->maxLength(500),
                    TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->default(0),
                    Toggle::make('is_active')->label('فعال')->default(true),
                    Toggle::make('can_create_projects')->label('امکان ایجاد پروژه')->helperText('پروفایل‌های این نوع می‌توانند پروژه جدید ثبت کنند.')->default(false),
                    Toggle::make('can_use_chat')->label('دسترسی به چت')->helperText('پروفایل‌های این نوع به چت داخلی دسترسی دارند.')->default(false),
                    Toggle::make('can_use_education')->label('دسترسی به آموزش')->helperText('پروفایل‌های این نوع به بخش آموزش (دوره‌ها، مقالات، اساتید) دسترسی دارند.')->default(false),
                    Toggle::make('can_use_screenplay')->label('دسترسی به فیلمنامه')->helperText('پروفایل‌های این نوع می‌توانند فیلمنامه آپلود و مدیریت کنند.')->default(false),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('name')->label('نام')->searchable()->sortable(),
                TextColumn::make('slug')->label('اسلاگ')->searchable(),
                TextColumn::make('fields_count')->label('تعداد فیلدها')->counts('fields')->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                IconColumn::make('can_create_projects')->label('ایجاد پروژه')->boolean()->sortable(),
                IconColumn::make('can_use_chat')->label('چت')->boolean()->sortable(),
                IconColumn::make('can_use_education')->label('آموزش')->boolean()->sortable(),
                IconColumn::make('can_use_screenplay')->label('فیلمنامه')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            FieldsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfileTypes::route('/'),
            'create' => Pages\CreateProfileType::route('/create'),
            'edit' => Pages\EditProfileType::route('/{record}/edit'),
        ];
    }
}

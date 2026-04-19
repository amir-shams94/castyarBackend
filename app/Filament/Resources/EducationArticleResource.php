<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EducationArticleResource\Pages;
use App\Models\EducationArticle;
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
use Filament\Forms\Components\DatePicker;

class EducationArticleResource extends Resource
{
    protected static ?string $model = EducationArticle::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'مقالات آموزش';

    protected static ?string $modelLabel = 'مقاله آموزش';

    protected static ?string $pluralModelLabel = 'مقالات آموزش';

    protected static ?string $navigationGroup = 'آموزش';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات مقاله')->schema([
                    TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    TextInput::make('slug')->label('اسلاگ (انگلیسی، یکتا)')->required()->maxLength(120)->unique(ignoreRecord: true)->regex('/^[a-z0-9\-]+$/'),
                    Textarea::make('excerpt')->label('خلاصه')->rows(2)->nullable(),
                    Textarea::make('body')->label('متن کامل')->rows(6)->nullable(),
                    FileUpload::make('image')->label('تصویر')->image()->directory('education-articles')->nullable(),
                    DatePicker::make('published_at')->label('تاریخ انتشار')->nullable(),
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
                TextColumn::make('slug')->label('اسلاگ')->searchable()->toggleable(),
                TextColumn::make('published_at')->label('تاریخ انتشار')->date('Y/m/d')->sortable()->toggleable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('published_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEducationArticles::route('/'),
            'create' => Pages\CreateEducationArticle::route('/create'),
            'edit' => Pages\EditEducationArticle::route('/{record}/edit'),
        ];
    }
}

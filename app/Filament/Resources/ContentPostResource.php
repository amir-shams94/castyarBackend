<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContentPostResource\Pages;
use App\Models\ContentPost;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContentPostResource extends Resource
{
    protected static ?string $model = ContentPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationLabel = 'اخبار و مقالات';

    protected static ?string $modelLabel = 'خبر / مقاله';

    protected static ?string $pluralModelLabel = 'اخبار و مقالات';

    protected static ?string $navigationGroup = 'مدیریت محتوا';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات')->schema([
                    TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    TextInput::make('slug')->label('اسلاگ (انگلیسی، یکتا)')->maxLength(120)->unique(ignoreRecord: true)->regex('/^[a-z0-9\-]+$/')->nullable(),
                    Select::make('type')
                        ->label('نوع')
                        ->options([
                            'article' => 'مقاله',
                            'news' => 'خبر',
                        ])
                        ->default('article')
                        ->required(),
                    Textarea::make('excerpt')->label('خلاصه')->rows(2)->nullable(),
                    Textarea::make('body')->label('متن کامل')->rows(8)->nullable(),
                    FileUpload::make('image')->label('تصویر')->image()->directory('content-posts')->nullable(),
                    DateTimePicker::make('published_at')->label('تاریخ انتشار')->nullable(),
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
                TextColumn::make('title')->label('عنوان')->searchable()->sortable()->limit(40),
                TextColumn::make('type')->label('نوع')->badge()->color(fn (string $state) => $state === 'news' ? 'info' : 'success'),
                TextColumn::make('published_at')->label('تاریخ انتشار')->dateTime('Y/m/d H:i')->sortable()->toggleable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')->label('نوع')->options(['article' => 'مقاله', 'news' => 'خبر']),
            ])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('published_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContentPosts::route('/'),
            'create' => Pages\CreateContentPost::route('/create'),
            'edit' => Pages\EditContentPost::route('/{record}/edit'),
        ];
    }
}

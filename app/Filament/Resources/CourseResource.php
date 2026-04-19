<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CourseResource\Pages;
use App\Filament\Resources\CourseResource\RelationManagers\ChaptersRelationManager;
use App\Filament\Resources\CourseResource\RelationManagers\EnrollmentsRelationManager;
use App\Filament\Resources\CourseResource\RelationManagers\ReviewsRelationManager;
use App\Models\Course;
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
use Filament\Forms\Components\FileUpload;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'دوره‌ها';

    protected static ?string $modelLabel = 'دوره';

    protected static ?string $pluralModelLabel = 'دوره‌ها';

    protected static ?string $navigationGroup = 'آموزش';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات دوره')->schema([
                    Select::make('instructor_id')
                        ->label('استاد')
                        ->relationship('instructor', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    TextInput::make('slug')->label('اسلاگ (انگلیسی، یکتا)')->required()->maxLength(120)->unique(ignoreRecord: true)->regex('/^[a-z0-9\-]+$/'),
                    Textarea::make('description')->label('توضیحات')->rows(4)->nullable(),
                    Select::make('level')->label('سطح')->options([
                        'مقدماتی' => 'مقدماتی',
                        'متوسط' => 'متوسط',
                        'پیشرفته' => 'پیشرفته',
                    ])->nullable(),
                    TextInput::make('price')->label('قیمت (ریال)')->numeric()->default(0),
                    TextInput::make('sessions')->label('تعداد جلسات')->numeric()->default(0),
                    TextInput::make('duration')->label('مدت (مثلاً 08:30:00)')->maxLength(20)->nullable(),
                    TextInput::make('duration_label')->label('برچسب مدت (مثلاً ۵ جلسه)')->maxLength(100)->nullable(),
                    FileUpload::make('thumbnail')->label('تصویر کوچک')->image()->directory('courses')->nullable(),
                    FileUpload::make('image')->label('تصویر اصلی')->image()->directory('courses')->nullable(),
                    TextInput::make('discount_percent')->label('درصد تخفیف')->numeric()->minValue(0)->maxValue(100)->default(0),
                    Toggle::make('is_popular')->label('محبوب')->default(false),
                    Toggle::make('is_free')->label('رایگان')->default(true),
                    Toggle::make('is_online')->label('دوره آنلاین (قابل تماشای ویدیو)')->default(false),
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
                TextColumn::make('instructor.name')->label('استاد')->searchable()->sortable(),
                TextColumn::make('title')->label('عنوان')->searchable()->sortable(),
                TextColumn::make('slug')->label('اسلاگ')->searchable()->toggleable(),
                TextColumn::make('level')->label('سطح')->toggleable(),
                TextColumn::make('price')->label('قیمت')->numeric()->sortable(),
                TextColumn::make('sessions')->label('جلسات')->sortable(),
                IconColumn::make('is_free')->label('رایگان')->boolean()->sortable(),
                IconColumn::make('is_popular')->label('محبوب')->boolean()->sortable(),
                IconColumn::make('is_online')->label('آنلاین')->boolean()->sortable(),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([\Filament\Tables\Actions\EditAction::make()])
            ->bulkActions([])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            ChaptersRelationManager::class,
            EnrollmentsRelationManager::class,
            ReviewsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }
}

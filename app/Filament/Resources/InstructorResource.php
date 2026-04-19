<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InstructorResource\Pages;
use App\Models\Instructor;
use App\Models\ProfileType;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;

class InstructorResource extends Resource
{
    protected static ?string $model = Instructor::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = 'اساتید';

    protected static ?string $modelLabel = 'استاد';

    protected static ?string $pluralModelLabel = 'اساتید';

    protected static ?string $navigationGroup = 'آموزش';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        $educatorTypeId = ProfileType::where('slug', 'educator')->value('id');
        $userQuery = $educatorTypeId
            ? \App\Models\User::query()->whereHas('profiles', fn ($q) => $q->where('profile_type_id', $educatorTypeId))
            : \App\Models\User::query()->whereRaw('1 = 0');

        return $form
            ->schema([
                Section::make('اطلاعات استاد')->schema([
                    Select::make('user_id')
                        ->label('کاربر (مدرس)')
                        ->options($userQuery->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->helperText('فقط کاربران با نوع پروفایل «مدرس و آموزش‌دهنده» در لیست اساتید API نمایش داده می‌شوند.'),
                    TextInput::make('name')->label('نام')->required()->maxLength(255),
                    TextInput::make('slug')->label('اسلاگ (انگلیسی، یکتا)')->required()->maxLength(120)->unique(ignoreRecord: true)->regex('/^[a-z0-9\-]+$/'),
                    TextInput::make('title')->label('عنوان / سمت')->maxLength(255)->nullable(),
                    FileUpload::make('avatar')->label('آواتار')->image()->directory('instructors')->nullable(),
                    TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->default(0),
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('user.name')->label('کاربر')->placeholder('—')->searchable()->sortable()->toggleable(),
                TextColumn::make('name')->label('نام')->searchable()->sortable(),
                TextColumn::make('slug')->label('اسلاگ')->searchable(),
                TextColumn::make('title')->label('عنوان')->searchable()->toggleable(),
                TextColumn::make('courses_count')->label('تعداد دوره‌ها')->counts('courses')->sortable(),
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
            'index' => Pages\ListInstructors::route('/'),
            'create' => Pages\CreateInstructor::route('/create'),
            'edit' => Pages\EditInstructor::route('/{record}/edit'),
        ];
    }
}

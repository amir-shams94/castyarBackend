<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers\ProjectRolesRelationManager;
use App\Models\Project;
use App\Models\User;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'پروژه‌ها';

    protected static ?string $modelLabel = 'پروژه';

    protected static ?string $pluralModelLabel = 'پروژه‌ها';

    protected static ?string $navigationGroup = 'سیستم پروژه و همکاری';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        $projectTypes = [
            'film' => 'فیلم',
            'series' => 'سریال',
            'theater' => 'تئاتر',
            'commercial' => 'تبلیغاتی',
        ];
        $budgetVisibility = [
            'public' => 'عمومی',
            'confidential' => 'محرمانه',
        ];
        $statusOptions = [
            'open' => 'باز',
            'closed' => 'بسته',
        ];

        return $form
            ->schema([
                Section::make('اطلاعات پروژه')->schema([
                    Select::make('owner_id')
                        ->label('صاحب پروژه')
                        ->relationship('owner', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('title')->label('نام پروژه')->required()->maxLength(255),
                    Select::make('type')->label('نوع')->options($projectTypes)->nullable(),
                    TextInput::make('genre')->label('ژانر')->maxLength(100)->nullable(),
                    Textarea::make('story_summary')->label('خلاصه داستان')->rows(4)->nullable(),
                    DatePicker::make('start_date')->label('تاریخ شروع تقریبی')->nullable(),
                    TextInput::make('budget')->label('بودجه')->numeric()->nullable(),
                    Select::make('budget_visibility')->label('نمایش بودجه')->options($budgetVisibility)->default('confidential'),
                    TextInput::make('city')->label('شهر')->maxLength(100)->nullable(),
                    TextInput::make('location')->label('موقعیت فیلمبرداری')->maxLength(255)->nullable(),
                    FileUpload::make('poster_image')
                        ->label('پوستر / تصویر شاخص')
                        ->image()
                        ->directory('projects')
                        ->maxSize(2048)
                        ->nullable(),
                    Select::make('status')->label('وضعیت')->options($statusOptions)->default('open'),
                    DatePicker::make('deadline')->label('مهلت')->nullable(),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('owner.name')->label('صاحب پروژه')->searchable()->sortable(),
                TextColumn::make('title')->label('نام پروژه')->searchable()->sortable(),
                TextColumn::make('type')->label('نوع')->formatStateUsing(fn ($state) => match ($state) {
                    'film' => 'فیلم',
                    'series' => 'سریال',
                    'theater' => 'تئاتر',
                    'commercial' => 'تبلیغاتی',
                    default => $state,
                })->sortable(),
                TextColumn::make('genre')->label('ژانر')->searchable()->toggleable(),
                TextColumn::make('status')->label('وضعیت')->badge()->formatStateUsing(fn ($state) => $state === 'open' ? 'باز' : 'بسته')->sortable(),
                TextColumn::make('start_date')->label('شروع')->date('Y/m/d')->sortable()->toggleable(),
                TextColumn::make('deadline')->label('مهلت')->date('Y/m/d')->sortable()->toggleable(),
            ])
            ->filters([])
            ->actions([
                \Filament\Tables\Actions\ViewAction::make(),
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            ProjectRolesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'view' => Pages\ViewProject::route('/{record}'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}

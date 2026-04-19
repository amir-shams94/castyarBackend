<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CrewRoleResource\Pages;
use App\Models\CrewRole;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;

class CrewRoleResource extends Resource
{
    protected static ?string $model = CrewRole::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'نقش‌های گروه';

    protected static ?string $modelLabel = 'نقش گروه';

    protected static ?string $pluralModelLabel = 'نقش‌های گروه';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات نقش')->schema([
                    TextInput::make('name')->label('نام (فارسی)')->required()->maxLength(255),
                    TextInput::make('slug')->label('اسلاگ')->maxLength(80)->unique(ignoreRecord: true),
                    TextInput::make('sort_order')->label('ترتیب')->numeric()->default(0),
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
                TextColumn::make('sort_order')->label('ترتیب')->sortable(),
            ])
            ->filters([])
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCrewRoles::route('/'),
            'create' => Pages\CreateCrewRole::route('/create'),
            'edit' => Pages\EditCrewRole::route('/{record}/edit'),
        ];
    }
}

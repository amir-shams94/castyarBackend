<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\ProfileType;
use App\Models\User;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'کاربران';
    protected static ?string $modelLabel = 'کاربر';
    protected static ?string $pluralModelLabel = 'کاربران';
    protected static ?string $navigationGroup = 'کاربران و پروفایل';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')->label('نام')->required()->maxLength(255),
                TextInput::make('phone')->label('شماره موبایل')->tel()->required()->maxLength(20)->unique(ignoreRecord: true),
                TextInput::make('email')->label('ایمیل')->email()->maxLength(255),
                TextInput::make('password')->label('رمز عبور')->password()->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)->dehydrated(fn ($state) => filled($state)),
                Select::make('profile_type')
                    ->label('نوع پروفایل')
                    ->options(ProfileType::where('is_active', true)->pluck('name', 'slug'))
                    ->multiple()
                    ->nullable(),
                Toggle::make('is_admin')->label('ادمین'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('name')->label('نام')->searchable(),
                TextColumn::make('phone')->label('موبایل')->searchable(),
                TextColumn::make('email')->label('ایمیل')->searchable(),
                TextColumn::make('profile_type')->label('نوع')->badge()->formatStateUsing(fn ($state) => is_array($state) ? implode(', ', $state) : ($state ?? '—')),
                TextColumn::make('is_admin')->label('ادمین')->badge()->formatStateUsing(fn ($state) => $state ? 'بله' : 'خیر'),
            ])
            ->filters([])
            ->actions([
                \Filament\Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\UserResource\RelationManagers\ProfilesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}

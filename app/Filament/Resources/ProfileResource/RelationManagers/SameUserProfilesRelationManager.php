<?php

namespace App\Filament\Resources\ProfileResource\RelationManagers;

use App\Filament\Forms\ProfileDynamicFormBuilder;
use App\Models\Profile;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SameUserProfilesRelationManager extends RelationManager
{
    protected static string $relationship = 'sameUserProfiles';

    protected static ?string $title = 'پروفایل‌های دیگر این کاربر';

    protected static ?string $recordTitleAttribute = 'alias';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('نوع و اطلاعات اصلی')->schema([
                    Select::make('profile_type_id')
                        ->label('نوع پروفایل')
                        ->relationship('profileType', 'name', fn ($query) => $query->where('is_active', true))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live(),
                    Select::make('status')
                        ->label('وضعیت تایید')
                        ->options([
                            Profile::STATUS_PENDING => 'در انتظار تایید',
                            Profile::STATUS_APPROVED => 'تایید شده',
                            Profile::STATUS_REJECTED => 'رد شده',
                        ])
                        ->default(Profile::STATUS_PENDING)
                        ->required(),
                    TextInput::make('alias')->label('نام هنری')->maxLength(100),
                    TextInput::make('city')->label('شهر')->maxLength(100),
                    Textarea::make('bio')->label('بیو')->rows(3),
                    Toggle::make('is_verified')->label('تأییدشده')->default(false),
                ]),
                Section::make('فیلدهای پروفایل')
                    ->schema(fn (Get $get) => ProfileDynamicFormBuilder::schemaForProfileType($get('profile_type_id')))
                    ->visible(fn (Get $get) => filled($get('profile_type_id')))
                    ->collapsible(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('profileType.name')->label('نوع پروفایل')->badge(),
                TextColumn::make('alias')->label('نام هنری')->placeholder('—'),
                TextColumn::make('city')->label('شهر')->placeholder('—'),
                TextColumn::make('status')->label('وضعیت تایید')->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        Profile::STATUS_PENDING => 'در انتظار تایید',
                        Profile::STATUS_APPROVED => 'تایید شده',
                        Profile::STATUS_REJECTED => 'رد شده',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        Profile::STATUS_PENDING => 'warning',
                        Profile::STATUS_APPROVED => 'success',
                        Profile::STATUS_REJECTED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('is_verified')->label('تأیید')->badge()->formatStateUsing(fn ($state) => $state ? 'بله' : 'خیر'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('افزودن پروفایل دیگر'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}

<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Filament\Forms\ProfileDynamicFormBuilder;
use App\Filament\Resources\ProfileResource;
use App\Models\Profile;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Actions\EditAction;

class ProfilesRelationManager extends RelationManager
{
    protected static string $relationship = 'profiles';

    protected static ?string $title = 'پروفایل‌های این کاربر';

    protected static ?string $recordTitleAttribute = 'alias';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('نوع و وضعیت')->schema([
                    Select::make('profile_type_id')
                        ->label('نوع پروفایل')
                        ->relationship('profileType', 'name', fn ($q) => $q->where('is_active', true))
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
                ]),
                Section::make('اطلاعات اصلی')->schema([
                    TextInput::make('alias')->label('نام هنری')->maxLength(100),
                    TextInput::make('city')->label('شهر')->maxLength(100),
                    Textarea::make('bio')->label('بیو')->rows(3),
                    Toggle::make('is_verified')->label('تأییدشده (نشان آبی)')->default(false),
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
                TextColumn::make('profileType.name')->label('نوع پروفایل')->badge()->sortable(),
                TextColumn::make('alias')->label('نام هنری')->placeholder('—')->searchable(),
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
                TextColumn::make('is_verified')->label('نشان آبی')->badge()->formatStateUsing(fn ($state) => $state ? 'بله' : 'خیر'),
            ])
            ->headerActions([
                CreateAction::make()->label('افزودن پروفایل'),
            ])
            ->actions([
                ViewAction::make()
                    ->label('نمایش')
                    ->url(fn (Profile $record): string => ProfileResource::getUrl('view', ['record' => $record])),
                EditAction::make()
                    ->label('ویرایش')
                    ->url(fn (Profile $record): string => ProfileResource::getUrl('edit', ['record' => $record])),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('هنوز پروفایلی ثبت نشده')
            ->emptyStateDescription('با «افزودن پروفایل» می‌توانید پروفایل جدید برای این کاربر ایجاد کنید.');
    }
}

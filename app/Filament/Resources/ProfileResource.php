<?php

namespace App\Filament\Resources;

use App\Filament\Forms\ProfileDynamicFormBuilder;
use App\Filament\Resources\ProfileResource\Pages;
use App\Models\Profile;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Section;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;

class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'پروفایل‌ها';

    protected static ?string $modelLabel = 'پروفایل';

    protected static ?string $pluralModelLabel = 'پروفایل‌ها';

    protected static ?string $navigationGroup = 'کاربران و پروفایل';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = Profile::pending()->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('کاربر و نوع پروفایل')->schema([
                    Select::make('user_id')
                        ->label('کاربر')
                        ->relationship('user', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->disabled(fn (?Profile $record) => $record !== null),
                    Select::make('profile_type_id')
                        ->label('نوع پروفایل')
                        ->relationship('profileType', 'name', fn ($query) => $query->where('is_active', true))
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(fn (?Profile $record) => $record === null),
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
                Section::make('اطلاعات مشترک')->schema([
                    TextInput::make('alias')->label('نام هنری')->maxLength(100),
                    TextInput::make('city')->label('شهر')->maxLength(100),
                    Textarea::make('bio')->label('بیو')->rows(4),
                    TextInput::make('age')->label('سن')->maxLength(20),
                    TextInput::make('height')->label('قد')->maxLength(20),
                    TextInput::make('eye_color')->label('رنگ چشم')->maxLength(50),
                    Select::make('domain')->label('حوزه')->options([
                        'cinema' => 'سینما',
                        'theater' => 'تئاتر',
                        'tv' => 'تلویزیون',
                        'digital' => 'دیجیتال',
                    ])->nullable(),
                    Toggle::make('is_verified')->label('تأییدشده (نشان آبی)'),
                ]),
                Section::make('فیلدهای پروفایل')
                    ->schema(fn (Get $get) => ProfileDynamicFormBuilder::schemaForProfileType($get('profile_type_id')))
                    ->visible(fn (Get $get) => filled($get('profile_type_id')))
                    ->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('user.name')->label('نام کاربر')->searchable()->sortable(),
                TextColumn::make('user.phone')->label('موبایل')->searchable(),
                TextColumn::make('profileType.name')->label('نوع پروفایل')->badge()->sortable(),
                TextColumn::make('alias')->label('نام هنری')->searchable(),
                TextColumn::make('city')->label('شهر')->searchable(),
                TextColumn::make('status')->label('وضعیت')->badge()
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
            ->filters([
                SelectFilter::make('status')
                    ->label('وضعیت تایید')
                    ->placeholder('همه')
                    ->options([
                        Profile::STATUS_PENDING => 'در انتظار تایید',
                        Profile::STATUS_APPROVED => 'تایید شده',
                        Profile::STATUS_REJECTED => 'رد شده',
                    ])
                    ->default(Profile::STATUS_PENDING),
            ])
            ->actions([
                ViewAction::make()
                    ->label('نمایش')
                    ->url(fn (Profile $record): string => ProfileResource::getUrl('view', ['record' => $record])),
                Action::make('approve')
                    ->label('تایید')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Profile $record): bool => $record->status === Profile::STATUS_PENDING)
                    ->action(fn (Profile $record) => $record->update(['status' => Profile::STATUS_APPROVED]))
                    ->requiresConfirmation(false),
                Action::make('reject')
                    ->label('رد')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Profile $record): bool => $record->status === Profile::STATUS_PENDING)
                    ->action(fn (Profile $record) => $record->update(['status' => Profile::STATUS_REJECTED]))
                    ->requiresConfirmation(),
                EditAction::make(),
            ])
            ->bulkActions([])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\ProfileResource\RelationManagers\SameUserProfilesRelationManager::class,
            \App\Filament\Resources\ProfileResource\RelationManagers\ProfilePostsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfiles::route('/'),
            'create' => Pages\CreateProfile::route('/create'),
            'view' => Pages\ViewProfile::route('/{record}'),
            'edit' => Pages\EditProfile::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'profileType']);
    }
}


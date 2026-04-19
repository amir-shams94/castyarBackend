<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MembershipPlanResource\Pages;
use App\Models\MembershipPlan;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;

class MembershipPlanResource extends Resource
{
    protected static ?string $model = MembershipPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'طرح‌های عضویت';

    protected static ?string $modelLabel = 'طرح عضویت';

    protected static ?string $pluralModelLabel = 'طرح‌های عضویت';

    protected static ?string $navigationGroup = 'تنظیمات';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('اطلاعات طرح')->schema([
                    TextInput::make('name')->label('نام')->required()->maxLength(100),
                    TextInput::make('slug')->label('اسلاگ')->required()->maxLength(50)->unique(ignoreRecord: true),
                    Textarea::make('description')->label('توضیح')->rows(2)->maxLength(500),
                    TextInput::make('price_toman')->label('قیمت (تومان)')->numeric()->default(0),
                    Select::make('interval')->label('دوره')->options(['month' => 'ماهانه', 'year' => 'سالانه'])->default('month'),
                    TextInput::make('sort_order')->label('ترتیب نمایش')->numeric()->default(0),
                    Toggle::make('is_active')->label('فعال')->default(true),
                ]),
                Section::make('ویژگی‌ها (لیست کلیدهای داخلی)')->schema([
                    Repeater::make('features')
                        ->label('')
                        ->simple(TextInput::make('value')->label('کلید ویژگی'))
                        ->formatStateUsing(fn ($state) => is_array($state) && (! empty($state) && is_string($state[0] ?? null))
                            ? array_map(fn ($v) => ['value' => $v], $state)
                            : $state)
                        ->dehydrateStateUsing(function ($state) {
                            return array_values(array_filter(array_map(
                                fn ($i) => is_array($i) ? ($i['value'] ?? null) : null,
                                $state ?? []
                            )));
                        }),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('شناسه')->sortable(),
                TextColumn::make('name')->label('نام')->searchable()->sortable(),
                TextColumn::make('slug')->label('اسلاگ'),
                TextColumn::make('price_toman')->label('قیمت')->numeric()->formatStateUsing(fn ($state) => number_format($state) . ' تومان'),
                TextColumn::make('interval')->label('دوره')->formatStateUsing(fn ($state) => $state === 'year' ? 'سالانه' : 'ماهانه'),
                IconColumn::make('is_active')->label('فعال')->boolean()->sortable(),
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
            'index' => Pages\ListMembershipPlans::route('/'),
            'create' => Pages\CreateMembershipPlan::route('/create'),
            'edit' => Pages\EditMembershipPlan::route('/{record}/edit'),
        ];
    }
}
